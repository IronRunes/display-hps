<main id="main-content">
    <section>
        <h1>Login</h1>
        <?php partial('messages'); ?>
        <form method="post" action="/user/access" class="small">
            <?php csrf(); ?>
            <div class="form-content">
                <div class="form-group">
                    <label for="username"><?php echo FE_LABELS['LBL_USERNAME']; ?>/<?php echo FE_LABELS['LBL_EMAIL']; ?></label>
                    <input type="text" name="username" id="username">
                </div>
                <div class="form-group">
                    <label for="password"><?php echo FE_LABELS['LBL_PASSWORD']; ?></label>
                    <input type="password" name="password" id="password">
                </div>
            </div>
            <div class="form-footer">
                <a href="/user/recover" title="Lost password recovery link"><?php echo FE_LABELS['LBL_LOST_PASSWORD']; ?></a>
                <button type="submit">Login <i class="stitch stitch--login"></i></button>
            </div>
        </form>
    </section>
</main>
