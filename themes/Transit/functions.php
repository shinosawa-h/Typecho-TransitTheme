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

    $sidebarBlock = new \Typecho\Widget\Helper\Form\Element\Checkbox(
        'sidebarBlock',
        [
            'ShowRecentPosts'    => _t('显示最新文章'),
            'ShowRecentComments' => _t('显示最近回复'),
            'ShowCategory'       => _t('显示分类'),
            'ShowArchive'        => _t('显示归档'),
            'ShowOther'          => _t('显示其它杂项')
        ],
        ['ShowRecentPosts', 'ShowRecentComments', 'ShowCategory', 'ShowArchive', 'ShowOther'],
        _t('侧边栏显示')
    );

    $form->addInput($sidebarBlock->multiMode());
}

function transit_escape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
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
