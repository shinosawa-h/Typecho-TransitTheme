<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<main id="main" class="main-content">
    <h1 class="archive-title"><?php $this->archiveTitle([
            'category' => _t('分类 %s 下的文章'),
            'search'   => _t('包含关键字 %s 的文章'),
            'tag'      => _t('标签 %s 下的文章'),
            'author'   => _t('%s 发布的文章')
        ], '', ''); ?></h1>

    <?php if ($this->have()): ?>
        <?php while ($this->next()): ?>
            <article class="entry">
                <header class="entry-header">
                    <h2 class="entry-title">
                        <a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a>
                    </h2>
                    <ul class="entry-meta">
                        <li>
                            <span class="meta-label"><?php _e('作者'); ?></span>
                            <a href="<?php $this->author->permalink(); ?>" rel="author"><?php $this->author(); ?></a>
                        </li>
                        <li>
                            <time datetime="<?php $this->date('c'); ?>"><?php $this->date(); ?></time>
                        </li>
                        <li>
                            <a href="<?php $this->permalink(); ?>#comments">
                                <?php $this->commentsNum(_t('暂无评论'), _t('1 条评论'), _t('%d 条评论')); ?>
                            </a>
                        </li>
                    </ul>
                </header>
                <div class="entry-content">
                    <?php $this->excerpt(160, '…'); ?>
                </div>
                <?php if ($this->categories): ?>
                    <?php transit_render_category_tags($this->categories); ?>
                <?php endif; ?>
            </article>
        <?php endwhile; ?>
    <?php else: ?>
        <article class="entry empty-state">
            <h2 class="entry-title"><?php _e('没有找到内容'); ?></h2>
            <p><?php _e('可以尝试更换关键字或从首页重新浏览。'); ?></p>
        </article>
    <?php endif; ?>

    <?php $this->pageNav('&laquo; 前一页', '后一页 &raquo;'); ?>
</main>

<?php $this->need('footer.php'); ?>
