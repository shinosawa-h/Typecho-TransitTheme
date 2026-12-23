<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<main id="main" class="main-content">
    <article class="post">
        <header class="post-header">
            <h1 class="post-title"><?php $this->title(); ?></h1>
            <ul class="post-meta">
                <li>
                    <span class="meta-label"><?php _e('作者'); ?></span>
                    <a href="<?php $this->author->permalink(); ?>" rel="author"><?php $this->author(); ?></a>
                </li>
                <li>
                    <span class="meta-label"><?php _e('时间'); ?></span>
                    <time datetime="<?php $this->date('c'); ?>"><?php $this->date(); ?></time>
                </li>
                <li>
                    <a href="<?php $this->permalink(); ?>#comments">
                        <?php $this->commentsNum(_t('暂无评论'), _t('1 条评论'), _t('%d 条评论')); ?>
                    </a>
                </li>
            </ul>
            <?php if ($this->categories): ?>
                <div class="post-categories">
                    <span class="meta-label"><?php _e('分类'); ?></span>
                    <?php transit_render_category_tags($this->categories); ?>
                </div>
            <?php endif; ?>
        </header>

        <div class="post-content">
            <?php $this->content(); ?>
        </div>

        <p class="tags">
            <span class="meta-label"><?php _e('标签'); ?></span>
            <?php $this->tags(' ', true, '无标签'); ?>
        </p>

        <nav class="post-near" aria-label="相邻文章">
            <div class="near-prev">
                <span class="near-label"><?php _e('上一篇'); ?></span>
                <?php $this->thePrev('%s', '<span class="near-empty">' . _t('无更旧文章') . '</span>'); ?>
            </div>
            <div class="near-next">
                <span class="near-label"><?php _e('下一篇'); ?></span>
                <?php $this->theNext('%s', '<span class="near-empty">' . _t('无更新文章') . '</span>'); ?>
            </div>
        </nav>
    </article>

    <?php $this->need('comments.php'); ?>
</main>

<?php $this->need('sidebar.php'); ?>
<?php $this->need('footer.php'); ?>
