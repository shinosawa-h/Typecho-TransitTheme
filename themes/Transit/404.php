<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php $this->need('header.php'); ?>

<main id="main" class="main-content error-page">
    <h1>404 - <?php _e('页面没找到'); ?></h1>
    <p><?php _e('你想查看的页面已被转移或删除了，要不要搜索看看：'); ?></p>
    <form method="post" role="search">
        <label for="s-404" class="visually-hidden"><?php _e('搜索关键字'); ?></label>
        <input type="text" id="s-404" name="s" required>
        <button type="submit" class="submit"><?php _e('搜索'); ?></button>
    </form>
</main>

<?php $this->need('footer.php'); ?>
