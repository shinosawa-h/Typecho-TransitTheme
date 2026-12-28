<?php
/**
 * 文章字数统计
 *
 * 按“中文逐字 + 西文/数字按词”统计正文，并写入 Typecho 自定义字段 word_count。
 *
 * @package WordCount
 * @author natsumeai
 * @version 0.1.0
 */

namespace TypechoPlugin\WordCount;

use Throwable;
use Typecho\Db;
use Typecho\Plugin as TypechoPlugin;
use Typecho\Plugin\PluginInterface;
use Typecho\Widget\Helper\Form;
use Typecho\Widget\Helper\Form\Element\Submit;
use Typecho\Widget\Helper\Form\Element\Text;
use Typecho\Widget\Helper\Layout;
use Utils\Markdown;
use Widget\Notice;

if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

class Plugin implements PluginInterface
{
    public const FIELD_NAME = 'word_count';

    private const ACTION_RECALCULATE = 'wordcount_recalculate';
    private const ACTION_DELETE = 'wordcount_delete';
    private const MARKDOWN_MARKER = '<!--markdown-->';

    /**
     * 注册发布、标记状态后的字数更新钩子，以及文章编辑页只读字段的展示和保存保护。
     */
    public static function activate()
    {
        TypechoPlugin::factory('Widget\Contents\Post\Edit')->finishPublish = __CLASS__ . '::refreshAfterPublish';
        TypechoPlugin::factory('Widget\Contents\Post\Edit')->finishMark = __CLASS__ . '::refreshAfterMark';
        TypechoPlugin::factory('Widget\Contents\Post\Edit')->getDefaultFieldItems = __CLASS__ . '::addReadOnlyField';
        TypechoPlugin::factory('Widget\Contents\Post\Edit')->write = __CLASS__ . '::enforceReadOnlyField';

        // Typecho's plugin settings page expects a plugin option row even when
        // the plugin has no conventional configuration fields.
        try {
            $db = Db::get();
            $optionName = 'plugin:WordCount';
            $exists = $db->fetchRow($db->select('name')
                ->from('table.options')
                ->where('name = ?', $optionName)
                ->limit(1));
            if (empty($exists)) {
                $db->query($db->insert('table.options')->rows([
                    'name'  => $optionName,
                    'value' => serialize([]),
                    'user'  => 0
                ]));
            }
        } catch (Throwable $e) {
            error_log('WordCount: ' . $e->getMessage());
        }

        return _t('文章字数统计已启用；已有文章请在插件设置中点击“重新计算全部文章字数”。');
    }

    /**
     * 禁用时保留字段，删除前可在设置中清理。
     */
    public static function deactivate()
    {
        return _t('文章字数统计已禁用；已有 word_count 字段仍保留，删除插件前可在设置中点击“删除全部 word_count 字段”。');
    }

    /**
     * 插件设置：显示当前填充情况，并提供重算、删除字段动作。
     */
    public static function config(Form $form)
    {
        [$postCount, $filledCount] = self::getStatusSummary();

        $info = new Layout('div', ['class' => 'typecho-option']);

        $status = new Layout('p');
        $status->html(sprintf(
            _t('当前共有 %d 篇文章，已有字数记录 %d 篇。'),
            $postCount,
            $filledCount
        ));
        $info->addItem($status);

        $rule = new Layout('p');
        $rule->html(_t('统计正文（不含文章标题）：中文汉字逐字计数，连续的拉丁字母或数字按一个词计数；标点、空白、HTML 标签和链接地址不计，正文中的代码文本按同一规则计数。'));
        $info->addItem($rule);

        $note = new Layout('p');
        $note->html(_t('字数保存在 Typecho 自定义字段 word_count 中，不新增数据表或列。首次部署或有旧文章时请点击“重新计算全部文章字数”；卸载插件前请点击“删除全部 word_count 字段”。'));
        $info->addItem($note);

        $form->addItem($info);

        $recalculate = new Submit(self::ACTION_RECALCULATE, null, _t('重新计算全部文章字数'));
        $recalculate->input->setAttribute('name', self::ACTION_RECALCULATE);
        $recalculate->input->setAttribute('value', '1');
        $recalculate->input->setAttribute('class', 'btn primary');
        $form->addInput($recalculate);

        $delete = new Submit(self::ACTION_DELETE, null, _t('删除全部 word_count 字段'));
        $delete->input->setAttribute('name', self::ACTION_DELETE);
        $delete->input->setAttribute('value', '1');
        $delete->input->setAttribute('class', 'btn');
        $confirmMessage = str_replace(
            ['\\', "'", "\r", "\n"],
            ['\\\\', "\\'", ' ', ' '],
            _t('确定删除全部文章的字数记录吗？文章本身不会被删除。')
        );
        $delete->input->setAttribute(
            'onclick',
            "return confirm('" . $confirmMessage . "');"
        );
        $form->addInput($delete);
    }

    /**
     * 避免 Typecho 的默认“保存设置”提示误导此插件没有常规设置。
     */
    public static function configCheck(array $settings): ?string
    {
        if (!empty($settings[self::ACTION_RECALCULATE]) || !empty($settings[self::ACTION_DELETE])) {
            return _t('正在处理字数统计操作');
        }

        return _t('字数统计插件没有需要保存的设置；请使用“重新计算全部文章字数”或“删除全部 word_count 字段”按钮。');
    }

    /**
     * 处理重算和删除字段动作。此插件不保存其他设置。
     */
    public static function configHandle(array $settings, bool $isInit = false)
    {
        if ($isInit) {
            return true;
        }

        try {
            if (!empty($settings[self::ACTION_RECALCULATE])) {
                $count = self::recalculateAll();
                Notice::alloc()->set(sprintf(_t('已重新计算 %d 篇文章的字数。'), $count), 'success');
            } elseif (!empty($settings[self::ACTION_DELETE])) {
                $count = self::deleteAllFields();
                Notice::alloc()->set(sprintf(_t('已删除 %d 条 word_count 字段记录。'), $count), 'success');
            }
        } catch (Throwable $e) {
            Notice::alloc()->set(_t('字数统计操作失败：') . $e->getMessage(), 'error');
        }

        return true;
    }

    public static function personalConfig(Form $form)
    {
    }

    /**
     * 文章发布后读取最终正文并更新字段。
     */
    public static function refreshAfterPublish(array $contents, $edit): void
    {
        $cid = isset($edit->cid) ? (int) $edit->cid : 0;
        if ($cid <= 0) {
            return;
        }

        try {
            self::refreshPost($cid);
        } catch (Throwable $e) {
            error_log('WordCount: ' . $e->getMessage());
        }
    }

    /**
     * 在后台批量标记文章状态后，保证已发布/可见文章的字数仍存在。
     */
    public static function refreshAfterMark($status, $post, $edit): void
    {
        $cid = (int) $post;
        if ($cid <= 0) {
            return;
        }

        try {
            self::refreshPost($cid);
        } catch (Throwable $e) {
            error_log('WordCount: ' . $e->getMessage());
        }
    }

    /**
     * 在文章编辑页把 word_count 显示为只读字段。
     *
     * Typecho 会把所有没有主题定义的字段渲染成可编辑的自定义字段行。这里把
     * word_count 注册成默认字段，由核心按字段名取出当前值；同时去掉显示输入的
     * fields[...] 名称，改由隐藏的原始字段数组提交，保留整数类型且避免可编辑
     * 的字段名、类型和删除控件。
     */
    public static function addReadOnlyField(Layout $layout): void
    {
        try {
            $edit = \Widget\Contents\Post\Edit::alloc();
            $fields = $edit->fields;
        } catch (Throwable $e) {
            return;
        }

        if (!is_object($fields) || !isset($fields->word_count) || !is_numeric($fields->word_count)) {
            return;
        }

        $count = (int) $fields->word_count;
        $field = new Text(
            self::FIELD_NAME,
            null,
            null,
            _t('字数'),
            _t('字段 word_count 由 WordCount 插件根据正文自动统计，不能手动修改。')
        );
        $field->value($count);
        $field->input->setAttribute('readonly', 'readonly');
        $field->input->setAttribute('aria-readonly', 'true');

        // Keep the visible input from being renamed to fields[word_count] so
        // the hidden raw field arrays below stay the single submitted value.
        $field->inputs = [];
        $field->container->addItem(new Layout('input', [
            'type' => 'hidden',
            'name' => 'fieldNames[]',
            'value' => self::FIELD_NAME,
        ]));
        $field->container->addItem(new Layout('input', [
            'type' => 'hidden',
            'name' => 'fieldTypes[]',
            'value' => 'int',
        ]));
        $field->container->addItem(new Layout('input', [
            'type' => 'hidden',
            'name' => 'fieldValues[]',
            'value' => (string) $count,
        ]));

        $layout->addItem($field);
    }

    /**
     * 保存前用当前字段值覆盖 word_count，并移除同名的可伪装提交。
     *
     * 只读输入的 HTML 属性只约束正常界面操作，因此这里在 Typecho 读取
     * fields 请求参数前重建原始字段数组。仅当当前文章已有数字型 word_count
     * 时启用，保持其他自定义字段的类型和顺序。
     */
    public static function enforceReadOnlyField(array $contents, $edit): array
    {
        if (!is_object($edit) || !isset($edit->request)) {
            return $contents;
        }

        try {
            $currentFields = $edit->fields;
            if (!is_object($currentFields) || !isset($currentFields->word_count)
                || !is_numeric($currentFields->word_count)) {
                return $contents;
            }

            $count = max(0, (int) $currentFields->word_count);
            $request = $edit->request;

            $customFields = $request->getArray('fields');
            if (is_array($customFields) && array_key_exists(self::FIELD_NAME, $customFields)) {
                unset($customFields[self::FIELD_NAME]);
                $request->setParam('fields', $customFields);
            }

            $names = $request->getArray('fieldNames');
            $types = $request->getArray('fieldTypes');
            $values = $request->getArray('fieldValues');
            $fieldNames = [];
            $fieldTypes = [];
            $fieldValues = [];

            foreach ($names as $index => $name) {
                if (!is_scalar($name) || trim((string) $name) === self::FIELD_NAME) {
                    continue;
                }

                $fieldNames[] = (string) $name;
                $fieldTypes[] = isset($types[$index]) && is_scalar($types[$index])
                    ? (string) $types[$index] : 'str';
                $fieldValues[] = isset($values[$index]) && is_scalar($values[$index])
                    ? (string) $values[$index] : '';
            }

            $fieldNames[] = self::FIELD_NAME;
            $fieldTypes[] = 'int';
            $fieldValues[] = (string) $count;
            $request->setParam('fieldNames', $fieldNames);
            $request->setParam('fieldTypes', $fieldTypes);
            $request->setParam('fieldValues', $fieldValues);
        } catch (Throwable $e) {
            error_log('WordCount: ' . $e->getMessage());
        }

        return $contents;
    }

    /**
     * 按“中文逐字 + 西文/数字按词”统计一段可来自数据库的正文。
     */
    public static function countText(string $text): int
    {
        $isMarkdown = 0 === strncmp($text, self::MARKDOWN_MARKER, strlen(self::MARKDOWN_MARKER));
        if ($isMarkdown) {
            $text = substr($text, strlen(self::MARKDOWN_MARKER));
            $html = Markdown::convert($text);
        } else {
            $html = $text;
        }

        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $html);
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $html);
        $html = preg_replace('/<!--.*?-->/s', ' ', $html);
        $html = preg_replace(
            '/<\/?(?:p|div|li|ul|ol|h[1-6]|pre|blockquote|table|thead|tbody|tr|td|th|br|hr)\b[^>]*>/i',
            ' ',
            $html
        );

        $plain = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // \p{Han} also matches CJK punctuation such as 。 and 《; count
        // ideographs by code point instead.
        $han = preg_match_all('/[\x{3007}\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}\x{F900}-\x{FAFF}\x{20000}-\x{2FA1F}]/u', $plain);
        $latin = preg_match_all('/[\p{Latin}\p{Nd}]+/u', $plain);

        if ($han === false || $latin === false) {
            return 0;
        }

        return $han + $latin;
    }

    /**
     * 重新计算所有 type=post 的文章，返回处理数量。
     */
    public static function recalculateAll(): int
    {
        $db = Db::get();
        $rows = $db->fetchAll($db->select('cid', 'text')
            ->from('table.contents')
            ->where('type = ?', 'post'));
        $count = 0;

        foreach ($rows as $row) {
            self::storeField((int) $row['cid'], self::countText((string) $row['text']));
            $count++;
        }

        return $count;
    }

    /**
     * 删除本插件写入的全部 word_count 字段，返回删除的行数。
     */
    public static function deleteAllFields(): int
    {
        $db = Db::get();
        return (int) $db->query($db->delete('table.fields')->where('name = ?', self::FIELD_NAME));
    }

    /**
     * 读取单篇最终正文并更新字段。
     */
    private static function refreshPost(int $cid): ?int
    {
        $db = Db::get();
        $row = $db->fetchRow($db->select('cid', 'text')
            ->from('table.contents')
            ->where('cid = ?', $cid)
            ->where('type = ?', 'post')
            ->limit(1));

        if (empty($row)) {
            return null;
        }

        $count = self::countText((string) $row['text']);
        self::storeField($cid, $count);
        return $count;
    }

    /**
     * 写入或更新 Typecho fields 表中的整数型 word_count 字段。
     */
    private static function storeField(int $cid, int $count): void
    {
        $db = Db::get();
        $exists = $db->fetchRow($db->select('cid')
            ->from('table.fields')
            ->where('cid = ?', $cid)
            ->where('name = ?', self::FIELD_NAME)
            ->limit(1));

        $values = [
            'type'        => 'int',
            'str_value'   => null,
            'int_value'   => $count,
            'float_value' => 0
        ];

        if (!empty($exists)) {
            $db->query($db->update('table.fields')
                ->rows($values)
                ->where('cid = ?', $cid)
                ->where('name = ?', self::FIELD_NAME));
            return;
        }

        $db->query($db->insert('table.fields')
            ->rows($values + [
                'cid'  => $cid,
                'name' => self::FIELD_NAME
            ]));
    }

    /**
     * 返回 [文章总数, 已有字数字段数]。
     */
    private static function getStatusSummary(): array
    {
        try {
            $db = Db::get();
            $posts = $db->fetchAll($db->select('cid')
                ->from('table.contents')
                ->where('type = ?', 'post'));
            $postIds = [];
            foreach ($posts as $post) {
                $postIds[(int) $post['cid']] = true;
            }

            $fields = $db->fetchAll($db->select('cid')
                ->from('table.fields')
                ->where('name = ?', self::FIELD_NAME));
            $filled = 0;
            foreach ($fields as $field) {
                if (isset($postIds[(int) $field['cid']])) {
                    $filled++;
                }
            }

            return [count($posts), $filled];
        } catch (Throwable $e) {
            return [0, 0];
        }
    }
}
