<main id="main-content">
    <section>
        <h1><?php echo $title; ?></h1>
        <?php partial('messages'); ?>
        <p class="helper"><i class="stitch stitch--info"></i> <?php echo FE_LABELS['LBL_PWD_RECOVERY_INSTRUCTIONS']; ?></p>
        <form method="post" action="/user/recover-send" class="small">
            <?php csrf(); ?>
            <div class="form-content">
                <div class="form-group">
                    <label for="username"><?php echo FE_LABELS['LBL_USERNAME']; ?>/<?php echo FE_LABELS['LBL_EMAIL']; ?></label>
                    <input type="text" name="username" id="username" required>
                </div>
            </div>
            <div class="form-footer">
                <a href="/user/login"><?php echo FE_LABELS['LBL_RETURN_TO_LOGIN']; ?> <i class="stitch stitch--arrow"></i></a>
                <button type="submit"><?php echo FE_LABELS['LBL_SEND_PASSWORD_RESET']; ?> <i class="stitch stitch--mail"></i></button>
            </div>
        </form>
    </section>
</main>
