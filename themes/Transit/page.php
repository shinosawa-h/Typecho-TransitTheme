<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<main id="main" class="main-content">
    <article class="post">
        <header class="post-header">
            <h1 class="post-title"><?php $this->title(); ?></h1>
        </header>
        <div class="post-content">
            <?php $this->content(); ?>
        </div>
    </article>

    <?php $this->need('comments.php'); ?>
</main>

<?php $this->need('sidebar.php'); ?>
<?php $this->need('footer.php'); ?>
