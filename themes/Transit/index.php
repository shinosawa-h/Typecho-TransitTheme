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

<main id="main" class="main-content home-index">
    <?php if ($this->have()): ?>
        <header class="index-header">
            <h1 class="index-title"><?php _e('最新文章'); ?></h1>
            <p class="index-count"><?php echo sprintf(_t('共 %d 篇'), $this->getTotal()); ?></p>
        </header>
        <?php while ($this->next()): ?>
            <article class="entry home-entry">
                <div class="entry-side">
                    <?php $wordCount = transit_get_word_count($this); ?>
                    <dl class="entry-facts">
                        <div>
                            <dt><?php _e('作者'); ?></dt>
                            <dd>
                                <a href="<?php $this->author->permalink(); ?>" rel="author"><?php $this->author(); ?></a>
                            </dd>
                        </div>
                        <div>
                            <dt><?php _e('日期'); ?></dt>
                            <dd>
                                <time datetime="<?php $this->date('c'); ?>"><?php $this->date(); ?></time>
                            </dd>
                        </div>
                        <?php if ($wordCount !== null): ?>
                            <div>
                                <dt><?php _e('字数'); ?></dt>
                                <dd><?php echo number_format($wordCount); ?> <?php _e('字'); ?></dd>
                            </div>
                        <?php endif; ?>
                        <div>
                            <dt><?php _e('评论'); ?></dt>
                            <dd>
                                <a href="<?php $this->permalink(); ?>#comments">
                                    <?php $this->commentsNum(_t('暂无评论'), _t('1 条评论'), _t('%d 条评论')); ?>
                                </a>
                            </dd>
                        </div>
                    </dl>
                </div>
                <div class="entry-main">
                    <h2 class="entry-title">
                        <a href="<?php $this->permalink(); ?>"><?php $this->title(); ?><span class="entry-title-mark" aria-hidden="true">→</span></a>
                    </h2>
                    <div class="entry-content">
                        <?php $this->excerpt(160, '…'); ?>
                    </div>
                    <?php if ($this->categories): ?>
                        <?php transit_render_category_tags($this->categories); ?>
                    <?php endif; ?>
                </div>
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
