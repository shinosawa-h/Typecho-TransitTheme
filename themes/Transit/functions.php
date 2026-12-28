<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

function themeConfig($form)
{
    $logoUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'logoUrl',
        null,
        null,
        _t('站点 LOGO 地址'),
        _t('在这里填入一个图片 URL 地址, 以在网站标题前加上一个 LOGO')
    );

    $form->addInput($logoUrl);

    $prismBundleUrl = new \Typecho\Widget\Helper\Form\Element\Text(
        'prismBundleUrl',
        null,
        null,
        _t('Prism Bundle URL'),
        _t('留空使用内置 Prism 1.29.0 的 bash/shell、c、cpp、rust、python、json 组件。自定义时，用 https://prismjs.com/download.html 生成包含 Prism core 与所需语言的 JS bundle，上传后填写完整 URL；填写后会替代内置脚本，不再做 SRI 校验。此设置只对启用了文章“代码高亮”的文章生效。')
    );

    $form->addInput($prismBundleUrl);
}

function themeFields($layout)
{
    $isLatex = new \Typecho\Widget\Helper\Form\Element\Radio(
        'isLatex',
        [
            1 => _t('启用'),
            0 => _t('关闭'),
        ],
        0,
        _t('LaTeX 渲染'),
        _t('仅对文章生效。使用 KaTeX 渲染正文中的 $...$ 与 $$...$$ 公式；默认关闭，按需启用。')
    );

    $layout->addItem($isLatex);

    $isCodeHighlight = new \Typecho\Widget\Helper\Form\Element\Radio(
        'isCodeHighlight',
        [
            1 => _t('启用'),
            0 => _t('关闭'),
        ],
        0,
        _t('代码高亮'),
        _t('仅对文章生效。使用 Prism 高亮正文中已标记语言的代码块；默认关闭，按需启用。')
    );

    $layout->addItem($isCodeHighlight);
}

/**
 * Keep the post-only feature switches out of the page editor.
 *
 * Page editing calls themeFields() and then themePageFields().
 */
function themePageFields($layout)
{
    foreach ($layout->getItems() as $item) {
        if (
            $item instanceof \Typecho\Widget\Helper\Form\Element
            && in_array($item->name, ['isLatex', 'isCodeHighlight'], true)
        ) {
            $layout->removeItem($item);
        }
    }
}

function transit_escape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function transit_get_prism_bundle_url($options)
{
    if (!is_object($options) || !isset($options->prismBundleUrl)) {
        return '';
    }

    if (!is_string($options->prismBundleUrl)) {
        return '';
    }

    $url = trim($options->prismBundleUrl);
    if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
        return '';
    }

    $parts = parse_url($url);
    if ($parts === false) {
        return '';
    }

    if (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
        return '';
    }

    return $url;
}

function transit_get_category_color($mid)
{
    $defaultColor = '#6b7280';

    if (!class_exists('\Typecho\Plugin') || !\Typecho\Plugin::exists('CatColor')) {
        return $defaultColor;
    }

    if (!class_exists('CatColor_Plugin') || !is_callable(['CatColor_Plugin', 'getCategoryColor'])) {
        return $defaultColor;
    }

    try {
        $color = CatColor_Plugin::getCategoryColor((int)$mid);
    } catch (Throwable $e) {
        return $defaultColor;
    }

    if (is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
        return strtolower($color);
    }

    return $defaultColor;
}

function transit_render_category_tags($categories, $class = 'category-tags')
{
    if (empty($categories) || !is_array($categories)) {
        return;
    }

    echo '<ul class="' . transit_escape($class) . '">';

    foreach ($categories as $category) {
        if (!is_array($category)) {
            continue;
        }

        $mid = isset($category['mid']) ? (int)$category['mid'] : 0;
        $color = transit_get_category_color($mid);
        $name = isset($category['name']) ? $category['name'] : '';
        $link = isset($category['permalink']) ? $category['permalink'] : '#';

        echo '<li class="category-tag" style="border-left-color:' . $color . '">'
            . '<a href="' . transit_escape($link) . '">' . transit_escape($name) . '</a>'
            . '</li>';
    }

    echo '</ul>';
}

/**
 * Read the current article's word_count field when the WordCount plugin is active.
 *
 * @param object $content Typecho content item.
 * @return int|null
 */
function transit_get_word_count($content)
{
    if (!is_object($content) || !class_exists('\Typecho\Plugin') || !\Typecho\Plugin::exists('WordCount')) {
        return null;
    }

    try {
        $fields = $content->fields;
    } catch (Throwable $e) {
        return null;
    }

    if (!is_object($fields) || !isset($fields->word_count) || !is_numeric($fields->word_count)) {
        return null;
    }

    $count = (int) $fields->word_count;
    return $count >= 0 ? $count : null;
}

/**
 * Whether a post-level feature switch is enabled.
 *
 * Feature switches are available on posts only. Independent pages keep their
 * article-like layout but do not load optional content scripts, even if an
 * older field value is still stored for that page.
 *
 * @param object $content Typecho content item.
 * @param string $fieldName Theme field name.
 * @return bool
 */
function transit_is_post_field_enabled($content, $fieldName)
{
    if (!is_object($content) || !method_exists($content, 'is') || !$content->is('post')) {
        return false;
    }

    try {
        $fields = $content->fields;
    } catch (Throwable $e) {
        return false;
    }

    return is_object($fields)
        && isset($fields->{$fieldName})
        && (string) $fields->{$fieldName} === '1';
}

/**
 * Whether the current post should load and render LaTeX.
 *
 * @param object $content Typecho content item.
 * @return bool
 */
function transit_should_render_latex($content)
{
    return transit_is_post_field_enabled($content, 'isLatex');
}

/**
 * Whether the current post should load and run Prism code highlighting.
 *
 * @param object $content Typecho content item.
 * @return bool
 */
function transit_should_render_code_highlight($content)
{
    return transit_is_post_field_enabled($content, 'isCodeHighlight');
}

/**
 * Add stable anchors to every article heading (h1-h6) and build a flat TOC.
 *
 * The article body itself is never rewritten; only heading elements receive
 * an id when they do not already have one. Existing ids are kept so permalinks
 * authored in content continue to work.
 *
 * @param string $content Rendered article HTML.
 * @return array{content:string,toc:string}
 */
function transit_prepare_content_with_toc($content)
{
    $headings = [];
    $usedIds = [];

    if (preg_match_all('/\sid\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', $content, $idMatches)) {
        foreach ($idMatches[1] as $rawId) {
            $id = trim($rawId, "\"'");
            if ($id !== '') {
                $usedIds[$id] = true;
            }
        }
    }

    $counter = 0;
    $content = preg_replace_callback(
        '/<h([1-6])(\s[^>]*)?>(.*?)<\/h\1>/is',
        function ($matches) use (&$headings, &$usedIds, &$counter) {
            $level = (int) $matches[1];
            $attributes = isset($matches[2]) ? $matches[2] : '';
            $inner = isset($matches[3]) ? $matches[3] : '';
            $id = '';

            if (preg_match('/\sid\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', $attributes, $idMatch)) {
                $id = trim($idMatch[1], "\"'");
            }

            if ($id === '') {
                do {
                    $counter++;
                    $id = 'post-section-' . $counter;
                } while (isset($usedIds[$id]));
                $usedIds[$id] = true;
                $attributes .= ' id="' . $id . '"';
            }

            $label = html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $label = trim(preg_replace('/\s+/u', ' ', $label));
            $headings[] = [
                'level' => $level,
                'id' => $id,
                'label' => $label,
            ];

            return '<h' . $level . $attributes . '>' . $inner . '</h' . $level . '>';
        },
        $content
    );

    $toc = '';
    if ($headings) {
        $toc = '<ol class="post-toc-list">';
        foreach ($headings as $heading) {
            if ($heading['label'] === '') {
                continue;
            }
            $toc .= '<li class="post-toc-level-' . $heading['level'] . '">'
                . '<a href="#' . htmlspecialchars($heading['id'], ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($heading['label'], ENT_QUOTES, 'UTF-8')
                . '</a></li>';
        }
        $toc .= '</ol>';
    }

    return [
        'content' => $content,
        'toc' => $toc,
    ];
}
