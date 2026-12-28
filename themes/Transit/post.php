<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<?php
ob_start();
$this->content();
$transitContent = transit_prepare_content_with_toc(ob_get_clean());
?>

<main id="main" class="main-content">
    <article class="post post-detail">
        <header class="post-header">
            <h1 class="post-title"><?php $this->title(); ?></h1>
            <?php if ($this->categories): ?>
                <div class="post-categories">
                    <span class="meta-label"><?php _e('分类'); ?></span>
                    <?php transit_render_category_tags($this->categories); ?>
                </div>
            <?php endif; ?>
        </header>

        <div class="post-layout">
            <aside class="post-aside" aria-label="<?php _e('文章信息与目录'); ?>">
                <?php $this->need('post-facts.php'); ?>

                <?php if ($transitContent['toc'] !== ''): ?>
                    <nav class="post-toc" aria-label="<?php _e('目录'); ?>">
                        <details class="post-toc-details" open>
                            <summary class="post-toc-title"><?php _e('目录'); ?></summary>
                            <div class="post-toc-body">
                                <?php echo $transitContent['toc']; ?>
                            </div>
                        </details>
                    </nav>
                <?php endif; ?>

                <a class="post-back-to-top" href="#top">
                    <span aria-hidden="true">↑</span>
                    <span><?php _e('回顶部'); ?></span>
                </a>
            </aside>

            <div class="post-main">
                <div class="post-content">
                    <?php echo $transitContent['content']; ?>
                </div>

                <p class="tags">
                    <span class="meta-label"><?php _e('标签'); ?></span>
                    <?php $this->tags(' ', true, '无标签'); ?>
                </p>

                <nav class="post-near" aria-label="<?php _e('相邻文章'); ?>">
                    <div class="near-prev">
                        <span class="near-label"><?php _e('上一篇'); ?></span>
                        <?php $this->thePrev('%s', '<span class="near-empty">' . _t('无更旧文章') . '</span>'); ?>
                    </div>
                    <div class="near-next">
                        <span class="near-label"><?php _e('下一篇'); ?></span>
                        <?php $this->theNext('%s', '<span class="near-empty">' . _t('无更新文章') . '</span>'); ?>
                    </div>
                </nav>

                <?php $this->need('comments.php'); ?>
            </div>
        </div>
    </article>
</main>

<?php $this->need('footer.php'); ?>
