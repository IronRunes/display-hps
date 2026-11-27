<?php if ($room_available): ?>
    <?php $room = $snapshot['data']['room']; ?>

    <main
        id="display-main-content"
        class="room-display"
        data-display-component="room"
        data-display-url="/display/roomData/<?php echo rawurlencode($room['slug']) ?>"
        data-display-revision="<?php echo htmlspecialchars(
            $snapshot['revision'],
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
    >
        <section>
        <article class="room-display__content">
            <header class="room-display__header">
                <h1 class="room-display__name" data-room-name>
                    <?php echo htmlspecialchars(
                        $room['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </h1>
            </header>

            <div class="room-display__event">
                <h2 class="room-display__title" data-room-title>
                    <?php echo $room['event_title_html'] ?>
                </h2>


                <div
                        class="room-display__description"
                        data-room-description
                        <?php echo trim($room['event_description_html'] ?? '') === ''
                                ? 'hidden'
                                : '' ?>
                >
                    <?php echo $room['event_description_html'] ?>
                </div>
                <p class="room-display__schedule" data-room-schedule>
                    <time data-room-date></time>

                    <span data-room-times>
                        <time data-room-start></time>
                        <span data-room-time-separator>–</span>
                        <time data-room-end></time>
                    </span>
                </p>


            </div>
        </article>
        </section>
        <script type="application/json" data-room-initial>
            <?php echo json_encode(
                $snapshot,
                JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
                | JSON_THROW_ON_ERROR
            ) ?>
        </script>
    </main>
<?php else: ?>
    <main id="main-content" class="room-unavailable">
        <p>Le informazioni sulla sala non sono disponibili.</p>
    </main>
<?php endif; ?>