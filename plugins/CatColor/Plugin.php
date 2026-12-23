<?php
/**
 * Typecho 分类着色插件
 *
 * @package CatColor
 * @author natsumeai
 * @version 0.4.0
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

class CatColor_Plugin implements Typecho_Plugin_Interface
{
    const DEFAULT_COLOR = '#6b7280';

    /**
     * 单次请求内的颜色缓存
     *
     * @var array|null
     */
    private static $colors = null;

    /**
     * Activate the plugin and ensure the color column exists.
     *
     * @throws Typecho_Plugin_Exception
     */
    public static function activate()
    {
        $db = Typecho_Db::get();
        $adapter = $db->getAdapterName();
        $prefix = $db->getPrefix();

        if (!preg_match('/^[A-Za-z0-9_]+$/', $prefix)) {
            throw new Typecho_Plugin_Exception(_t('数据库表前缀包含不支持的字符'));
        }

        try {
            if (!self::columnExists($db, $adapter, $prefix)) {
                $db->query("ALTER TABLE `{$prefix}metas` ADD `category_color` VARCHAR(7) DEFAULT NULL");
            }
        } catch (Throwable $e) {
            throw new Typecho_Plugin_Exception(_t('检查或添加 `category_color` 列失败: ') . $e->getMessage());
        }

        return _t('分类颜色标注插件启用成功');
    }

    /**
     * Deactivate the plugin without deleting color data.
     */
    public static function deactivate()
    {
        return _t('分类颜色标注插件已禁用');
    }

    /**
     * Configuration for the plugin.
     */
    public static function config(Typecho_Widget_Helper_Form $form)
    {
        $db = Typecho_Db::get();

        try {
            $cats = $db->fetchAll($db->select()->from('table.metas')
                ->where('type = ?', 'category')
                ->order('table.metas.order', Typecho_Db::SORT_ASC));
        } catch (Throwable $e) {
            Typecho_Widget::widget('Widget_Notice')->set(_t('读取分类失败，暂时无法配置颜色'), 'error');
            return;
        }

        foreach ($cats as $cat) {
            $mid = (int)$cat['mid'];
            $current = self::normalizeColor($cat['category_color'] ?? null);

            $colorField = new Typecho_Widget_Helper_Form_Element_Text(
                'category_color' . $mid,
                null,
                $current !== null ? $current : self::DEFAULT_COLOR,
                _t('分类：') . $cat['name'],
                _t('请输入十六进制颜色代码，例如 #69e 或 #6699ee')
            );
            $form->addInput($colorField);
        }
    }

    /**
     * Validate and persist category colors.
     *
     * @param array $config
     */
    public static function configHandle(array $config)
    {
        $db = Typecho_Db::get();
        $notice = Typecho_Widget::widget('Widget_Notice');
        $errors = [];

        try {
            $rows = $db->fetchAll($db->select('mid')->from('table.metas')
                ->where('type = ?', 'category'));
        } catch (Throwable $e) {
            $notice->set(_t('读取分类失败，颜色未更新'), 'error');
            return;
        }

        $validMids = [];
        foreach ($rows as $row) {
            $validMids[(int)$row['mid']] = true;
        }

        $clean = [];
        $enteredColors = [];

        foreach ($config as $name => $value) {
            if (!preg_match('/^category_color(\d+)$/', (string)$name, $matches)) {
                continue;
            }

            $mid = (int)$matches[1];
            if (!isset($validMids[$mid])) {
                continue;
            }

            $color = self::normalizeColor($value);
            if ($color === null) {
                $color = self::DEFAULT_COLOR;
                $errors[] = sprintf(_t('分类 #%d 的颜色无效，已使用默认颜色'), $mid);
            }

            $enteredColors[$mid] = $color;
            $clean[$name] = $color;
        }

        foreach ($enteredColors as $mid => $color) {
            try {
                $db->query($db->update('table.metas')
                    ->rows(['category_color' => $color])
                    ->where('mid = ?', $mid)
                    ->where('type = ?', 'category'));
            } catch (Throwable $e) {
                $errors[] = sprintf(_t('分类 #%d 的颜色保存失败'), $mid);
            }
        }

        try {
            Helper::configPlugin('CatColor', $clean);
        } catch (Throwable $e) {
            $errors[] = _t('插件配置保存失败');
        }

        foreach ($errors as $error) {
            $notice->set($error, 'error');
        }

        if (empty($errors)) {
            $notice->set(_t('分类颜色配置更新成功'), 'success');
        }
    }

    /**
     * No personal configuration needed.
     */
    public static function personalConfig(Typecho_Widget_Helper_Form $form)
    {
    }

    /**
     * Get one category color without throwing.
     *
     * @param int|string $mid
     * @return string|null normalized #rrggbb or null
     */
    public static function getCategoryColor($mid): ?string
    {
        $mid = (int)$mid;
        if ($mid <= 0) {
            return null;
        }

        $colors = self::getCategoryColors();
        return isset($colors[$mid]) ? $colors[$mid] : null;
    }

    /**
     * Get all valid category colors without throwing.
     *
     * @return array<int, string> mid => #rrggbb
     */
    public static function getCategoryColors(): array
    {
        if (self::$colors !== null) {
            return self::$colors;
        }

        $colors = [];

        try {
            $db = Typecho_Db::get();
            $rows = $db->fetchAll($db->select('mid', 'category_color')
                ->from('table.metas')
                ->where('type = ?', 'category'));

            foreach ($rows as $row) {
                $color = self::normalizeColor($row['category_color'] ?? null);
                if ($color !== null) {
                    $colors[(int)$row['mid']] = $color;
                }
            }
        } catch (Throwable $e) {
            $colors = [];
        }

        self::$colors = $colors;
        return self::$colors;
    }

    /**
     * Check whether a color is a 3 or 6 digit hex color.
     *
     * @param mixed $color
     */
    public static function isValidColor($color): bool
    {
        return self::normalizeColor($color) !== null;
    }

    /**
     * Normalize a hex color to lowercase #rrggbb.
     *
     * @param mixed $color
     * @return string|null
     */
    private static function normalizeColor($color): ?string
    {
        if (!is_string($color)) {
            return null;
        }

        $color = trim($color);
        if ($color === '') {
            return null;
        }

        if ($color[0] === '#') {
            $color = substr($color, 1);
        }

        if (preg_match('/^[0-9a-fA-F]{3}$/', $color)) {
            $color = $color[0] . $color[0]
                . $color[1] . $color[1]
                . $color[2] . $color[2];
        } elseif (!preg_match('/^[0-9a-fA-F]{6}$/', $color)) {
            return null;
        }

        return '#' . strtolower($color);
    }

    /**
     * Check whether the metas table has a category_color column.
     *
     * @throws Typecho_Plugin_Exception
     */
    private static function columnExists($db, string $adapter, string $prefix): bool
    {
        if (stripos($adapter, 'sqlite') !== false) {
            $columns = $db->fetchAll($db->query("PRAGMA table_info(`{$prefix}metas`)"));
            foreach ($columns as $column) {
                if (isset($column['name']) && strtolower((string)$column['name']) === 'category_color') {
                    return true;
                }
            }
            return false;
        }

        if (stripos($adapter, 'mysql') !== false) {
            $columns = $db->fetchAll($db->query(
                "SHOW COLUMNS FROM `{$prefix}metas` LIKE 'category_color'"
            ));
            return !empty($columns);
        }

        throw new Typecho_Plugin_Exception(_t('不支持的数据库适配器'));
    }
}
