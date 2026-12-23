<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
</div><!-- end .layout -->

<footer class="site-footer">
    <div class="container">
        <p>&copy; <?php echo date('Y'); ?> <a href="<?php $this->options->siteUrl(); ?>"><?php $this->options->title(); ?></a>.
            <?php _e('由 <a href="https://typecho.org">Typecho</a> 驱动'); ?></p>
    </div>
</footer>

<?php $this->footer(); ?>
</body>
</html>
