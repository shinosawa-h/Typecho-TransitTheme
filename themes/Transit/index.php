<?php
/**
 * Transit theme for Typecho
 *
 * @package Typecho Transit Theme
 * @author Natsusora
 * @version 0.3
 * @link https://github.com/Natsusora-no-Perseus/Typecho-TransitTheme
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

<main id="main" class="main-content">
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

        <?php $this->pageNav('&laquo; 前一页', '后一页 &raquo;'); ?>
    <?php else: ?>
        <article class="entry empty-state">
            <h1 class="entry-title"><?php _e('还没有文章'); ?></h1>
        </article>
    <?php endif; ?>
</main>

<?php $this->need('footer.php'); ?>
