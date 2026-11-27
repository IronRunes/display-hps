<main
        id="display-main-content"
        data-display-component="notice"
        data-display-url="/display/noticeData"
        data-display-revision="<?php echo htmlspecialchars(
                $snapshot['revision'],
                ENT_QUOTES,
                'UTF-8'
        ); ?>"
>
    <section class="notice-section">

        <h2>Annuncio ~ <span class="italics">Announcement</span></h2>
        <div class="notice-wrapper">
            <h3 data-notice-title><?php echo $snapshot['data']['title_html']; ?></h3>
            <div class="notice-content" data-notice-content>
                <p><?php echo $snapshot['data']['content_html']; ?></p>
            </div>
        </div>
    </section>
</main>