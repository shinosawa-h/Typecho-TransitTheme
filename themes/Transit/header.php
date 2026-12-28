<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php
$searchKeyword = \Typecho\Request::getInstance()->get('s', '');
if (!is_string($searchKeyword)) {
    $searchKeyword = '';
}
$transitRenderLatex = transit_should_render_latex($this);
$transitRenderCodeHighlight = transit_should_render_code_highlight($this);
$transitPrismBundleUrl = $transitRenderCodeHighlight
    ? transit_get_prism_bundle_url($this->options)
    : '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="<?php $this->options->charset(); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="<?php $this->options->themeUrl('js/preferences.js'); ?>"></script>
    <title><?php $this->archiveTitle([
            'category' => _t('分类 %s 下的文章'),
            'search'   => _t('包含关键字 %s 的文章'),
            'tag'      => _t('标签 %s 下的文章'),
            'author'   => _t('%s 发布的文章')
        ], '', ' - '); ?><?php $this->options->title(); ?></title>
    <link rel="preconnect" href="https://code.cdn.mozilla.net">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://code.cdn.mozilla.net/fonts/fira.css"
          media="print" onload="this.media='all'">
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Noto+Sans+SC:wght@100..900&display=swap"
          media="print" onload="this.media='all'">
    <link rel="stylesheet" href="<?php $this->options->themeUrl('style.css'); ?>">
    <?php if ($transitRenderLatex): ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css" integrity="sha384-nB0miv6/jRmo5UMMR1wu3Gz6NLsoTkbqJghGIsx//Rlm+ZU03BU6SQNC66uf4l5+" crossorigin="anonymous">
        <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js" integrity="sha384-7zkQWkzuo3B5mTepMUcHkMB5jZaolc2xDwL6VFqjFALcbeS9Ggm/Yr2r3Dy4lfFg" crossorigin="anonymous"></script>
        <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js" integrity="sha384-43gviWU0YVjaDtb/GhzOouOXtZMP/7XUzwPTstBeZFe/+rCMvRwr4yROQP43s0Xk" crossorigin="anonymous"></script>
        <script defer src="<?php $this->options->themeUrl('js/latex.js'); ?>"></script>
    <?php endif; ?>
    <?php if ($transitRenderCodeHighlight): ?>
        <?php if ($transitPrismBundleUrl !== ''): ?>
            <script defer data-manual src="<?php echo transit_escape($transitPrismBundleUrl); ?>"></script>
        <?php else: ?>
            <script defer data-manual src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/prism-core.min.js" integrity="sha384-MXybTpajaBV0AkcBaCPT4KIvo0FzoCiWXgcihYsw4FUkEz0Pv3JGV6tk2G8vJtDc" crossorigin="anonymous"></script>
            <script defer src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/prism-clike.min.js" integrity="sha384-7LHwxHIDSHTBleLmgDWZbC/IMJsfYfFVOihKhvsrxYW4j47YQcRwZja4ToFE3bA8" crossorigin="anonymous"></script>
            <script defer src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/prism-c.min.js" integrity="sha384-gaD4ncierlmWk42Z3BmTp37/z+Dqt8V4Wf74UjTvFeo+M+SgnEI6Ysd98pWhksQv" crossorigin="anonymous"></script>
            <script defer src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/prism-cpp.min.js" integrity="sha384-NiOrAquf32LSG3Vuig99LKS03EZPUuM8a51NOp+XXsqx08hUVo3wbNWALY7K/2J8" crossorigin="anonymous"></script>
            <script defer src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/prism-bash.min.js" integrity="sha384-9WmlN8ABpoFSSHvBGGjhvB3E/D8UkNB9HpLJjBQFC2VSQsM1odiQDv4NbEo+7l15" crossorigin="anonymous"></script>
            <script defer src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/prism-rust.min.js" integrity="sha384-JyDgFjMbyrE/TGiEUSXW3CLjQOySrsoiUNAlXTFdIsr/XUfaB7E+eYlR+tGQ9bCO" crossorigin="anonymous"></script>
            <script defer src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/prism-python.min.js" integrity="sha384-WJdEkJKrbsqw0evQ4GB6mlsKe5cGTxBOw4KAEIa52ZLB7DDpliGkwdme/HMa5n1m" crossorigin="anonymous"></script>
            <script defer src="https://cdn.jsdelivr.net/npm/prismjs@1.29.0/components/prism-json.min.js" integrity="sha384-RhrmFFMb0ZCHImjFMpR/UE3VEtIVTCtNrtKQqXCzqXZNJala02N3UbVhi+qzw3CY" crossorigin="anonymous"></script>
        <?php endif; ?>
        <script defer src="<?php $this->options->themeUrl('js/code-highlight.js'); ?>"></script>
    <?php endif; ?>
    <?php $this->header(); ?>
</head>
<body id="top">
<a class="skip-link" href="#main">跳到正文</a>

<header class="site-header">
    <div class="container">
        <div class="header-inner">
            <div class="site-branding">
                <?php if ($this->options->logoUrl): ?>
                    <a class="site-logo" href="<?php $this->options->siteUrl(); ?>">
                        <img src="<?php $this->options->logoUrl(); ?>" alt="">
                    </a>
                <?php endif; ?>
                <div class="site-text">
                    <a class="site-title" href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a>
                    <?php if ($this->options->description): ?>
                        <p class="site-description"><?php $this->options->description(); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <details class="settings-menu">
                <summary><?php _e('设置'); ?></summary>
                <div class="settings-panel">
                    <div class="settings-group">
                        <p class="settings-label" id="settings-theme-label"><?php _e('主题'); ?></p>
                        <fieldset class="settings-choice" aria-labelledby="settings-theme-label">
                            <legend class="visually-hidden"><?php _e('主题'); ?></legend>
                            <label>
                                <input type="radio" name="transit-theme" id="theme-auto" value="auto" checked>
                                <span><?php _e('自动'); ?></span>
                            </label>
                            <label>
                                <input type="radio" name="transit-theme" id="theme-dark" value="dark">
                                <span><?php _e('暗色'); ?></span>
                            </label>
                            <label>
                                <input type="radio" name="transit-theme" id="theme-light" value="light">
                                <span><?php _e('亮色'); ?></span>
                            </label>
                        </fieldset>
                    </div>
                    <?php if ($this->is('post') || $this->is('page')): ?>
                        <div class="settings-group mige-group">
                            <p class="settings-label" id="settings-mige-label"><?php _e('重排版脚本'); ?></p>
                            <fieldset class="settings-choice" aria-labelledby="settings-mige-label">
                                <legend class="visually-hidden"><?php _e('重排版脚本'); ?></legend>
                                <label>
                                    <input type="radio" name="transit-mige" id="mige-on" value="on" checked>
                                    <span><?php _e('开启'); ?></span>
                                </label>
                                <label>
                                    <input type="radio" name="transit-mige" id="mige-off" value="off">
                                    <span><?php _e('关闭'); ?></span>
                                </label>
                            </fieldset>
                        </div>
                    <?php endif; ?>
                </div>
            </details>
        </div>
    </div>

    <div class="container">
        <div class="nav-row">
            <nav class="site-nav" aria-label="主导航">
                <ul class="nav-list">
                    <li>
                        <a<?php if ($this->is('index')): ?> aria-current="page"<?php endif; ?>
                            href="<?php $this->options->siteUrl(); ?>"><?php _e('首页'); ?></a>
                    </li>
                    <?php \Widget\Contents\Page\Rows::alloc()->to($pages); ?>
                    <?php while ($pages->next()): ?>
                        <li>
                            <a<?php if ($this->is('page', $pages->slug)): ?> aria-current="page"<?php endif; ?>
                                href="<?php $pages->permalink(); ?>"><?php $pages->title(); ?></a>
                        </li>
                    <?php endwhile; ?>
                    <li>
                        <details class="nav-details">
                            <summary><?php _e('分类'); ?></summary>
                            <?php \Widget\Metas\Category\Rows::alloc()->listCategories('wrapClass=nav-sublist'); ?>
                        </details>
                    </li>
                    <li>
                        <details class="nav-details">
                            <summary><?php _e('归档'); ?></summary>
                            <ul class="nav-sublist">
                                <?php \Widget\Contents\Post\Date::alloc('type=month&format=F Y')
                                    ->parse('<li><a href="{permalink}">{date}</a></li>'); ?>
                            </ul>
                        </details>
                    </li>
                    <li>
                        <details class="nav-details">
                            <summary><?php _e('最新'); ?></summary>
                            <ul class="nav-sublist">
                                <li class="nav-heading"><?php _e('最新文章'); ?></li>
                                <?php \Widget\Contents\Post\Recent::alloc()
                                    ->parse('<li><a href="{permalink}">{title}</a></li>'); ?>
                                <li class="nav-heading"><?php _e('最新评论'); ?></li>
                                <?php \Widget\Comments\Recent::alloc()->to($comments); ?>
                                <?php $outCommentCnt = 0; ?>
                                <?php while ($comments->next() && $outCommentCnt < 5): ?>
                                    <?php $outCommentCnt++; ?>
                                    <li>
                                        <a href="<?php $comments->permalink(); ?>"><?php $comments->author(false); ?></a>：<?php $comments->excerpt(15, '…'); ?>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                        </details>
                    </li>
                    <li>
                        <details class="nav-details">
                            <summary><?php _e('更多'); ?></summary>
                            <ul class="nav-sublist">
                                <?php if ($this->user->hasLogin()): ?>
                                    <li><a href="<?php $this->options->adminUrl(); ?>"><?php _e('进入后台'); ?>
                                            (<?php $this->user->screenName(); ?>)</a></li>
                                    <li><a href="<?php $this->options->logoutUrl(); ?>"><?php _e('退出'); ?></a></li>
                                <?php else: ?>
                                    <li><a href="<?php $this->options->adminUrl('login.php'); ?>"><?php _e('登录'); ?></a></li>
                                <?php endif; ?>
                                <li><a href="<?php $this->options->feedUrl(); ?>"><?php _e('文章 RSS'); ?></a></li>
                                <li><a href="<?php $this->options->commentsFeedUrl(); ?>"><?php _e('评论 RSS'); ?></a></li>
                            </ul>
                        </details>
                    </li>
                </ul>
            </nav>

            <form class="search-form" method="post" action="<?php $this->options->siteUrl(); ?>" role="search">
                <label for="s" class="visually-hidden"><?php _e('搜索关键字'); ?></label>
                <input type="text" id="s" name="s" placeholder="<?php _e('输入关键字搜索'); ?>"
                       value="<?php echo transit_escape($searchKeyword); ?>">
                <button type="submit"><?php _e('搜索'); ?></button>
            </form>
        </div>
    </div>
</header>

<div class="container layout">
