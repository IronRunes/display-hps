<?php if ($rooms_available): ?>
    <main
        id="display-main-content"
        class="rooms-display"
        data-display-component="rooms"
        data-display-url="/display/roomsData"
        data-display-revision="<?php echo htmlspecialchars(
            $snapshot['revision'],
            ENT_QUOTES,
            'UTF-8'
        ); ?>"
    >
        <section>





        <div class="rooms-display__list" data-rooms-list></div>

        <p class="rooms-display__empty" data-rooms-empty hidden>
            Nessun evento da visualizzare.
        </p>
        </section>

        <template data-room-card-template>
            <article class="rooms-display__room room-display__content" data-room-card>
                <header class="room-display__header">
                    <h1 class="room-display__name" data-room-name></h1>
                </header>

                <div class="room-display__event">
                    <div class="room-display__title-box">
                        <h2
                                class="room-display__title"
                                data-room-title
                        ></h2>
                    </div>

                    <p
                        class="room-display__schedule"
                        data-room-schedule
                        hidden
                    >
                        <time data-room-date hidden></time>

                        <span data-room-times hidden>
                            <time data-room-start hidden></time>
                            <span data-room-time-separator hidden>–</span>
                            <time data-room-end hidden></time>
                        </span>
                    </p>

                    <div
                        class="room-display__description"
                        data-room-description
                        hidden
                    ></div>
                </div>
            </article>
        </template>

        <script type="application/json" data-rooms-initial>
            <?php echo json_encode(
                $snapshot,
                JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
                | JSON_THROW_ON_ERROR
            ); ?>
        </script>
    </main>
<?php else: ?>
    <main id="main-content" class="rooms-unavailable">
        <p>Le informazioni sulle sale non sono disponibili.</p>
    </main>
<?php endif; ?>