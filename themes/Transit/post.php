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
                <dl class="post-facts">
                    <div>
                        <dt><?php _e('作者'); ?></dt>
                        <dd><a href="<?php $this->author->permalink(); ?>" rel="author"><?php $this->author(); ?></a></dd>
                    </div>
                    <div>
                        <dt><?php _e('时间'); ?></dt>
                        <dd><time datetime="<?php $this->date('c'); ?>"><?php $this->date(); ?></time></dd>
                    </div>
                    <div>
                        <dt><?php _e('评论'); ?></dt>
                        <dd>
                            <a href="<?php $this->permalink(); ?>#comments">
                                <?php $this->commentsNum(_t('暂无评论'), _t('1 条评论'), _t('%d 条评论')); ?>
                            </a>
                        </dd>
                    </div>
                </dl>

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
