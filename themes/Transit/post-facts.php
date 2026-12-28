<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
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
