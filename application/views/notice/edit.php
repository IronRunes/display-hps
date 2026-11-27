<main id="main-content">
    <section class="">
        <h1><?php echo $title; ?></h1>
        <?php partial('messages'); ?>
        <form method="post" action="/notice/save" class="small validate hps-form" novalidate>
            <?php csrf(); ?>

            <div class="form-content">
                <div class="form-group">
                    <label for="title">Titolo</label>
                    <textarea rows="7" name="title" id="title" required data-formatting="basic"><?php echo $notice->title; ?></textarea>
                    <div class="user-invalid-error"></div>
                </div>

                <div class="form-group">
                    <label for="content">Contenuto</label>
                    <textarea name="content" rows="7" id="content" data-formatting="basic" required><?php echo $notice->content; ?></textarea>
                </div>
            </div>

            <div class="form-footer">
                <button type="submit"><?php echo FE_LABELS['LBL_SAVE']; ?> <i class="stitch stitch--save "></i></button>
            </div>
        </form>
    </section>
</main>