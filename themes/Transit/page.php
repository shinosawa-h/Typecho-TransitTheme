<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<main id="main" class="main-content">
    <article class="post post-detail">
        <header class="post-header">
            <h1 class="post-title"><?php $this->title(); ?></h1>
        </header>

        <div class="post-layout">
            <aside class="post-aside" aria-label="<?php _e('页面信息'); ?>">
                <?php $this->need('post-facts.php'); ?>
            </aside>

            <div class="post-main">
                <div class="post-content">
                    <?php $this->content(); ?>
                </div>

                <?php $this->need('comments.php'); ?>
            </div>
        </div>
    </article>
</main>

<?php $this->need('footer.php'); ?>
