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

            <!-- Webview Checker -->
            <div id="wv-debug" style="position:relative; top:10px; left:10px; z-index:99999; background:black; color:white; padding:12px; font-size:20px; font-family:monospace;"></div>

            <script>
                const ua = navigator.userAgent;
                // Matches "Chrome/114.0.5735.196" which corresponds to the Android System WebView version
                const match = ua.match(/Chrome\/([\d.]+)/);
                const webviewVersion = match ? match[1] : "Unknown";
                const sizes = {
                    width: window.innerWidth,
                    height: window.innerHeight,
                    dpr: window.devicePixelRatio
                };
                document.getElementById("wv-debug").innerText =
                    `WebView Version: ${webviewVersion}\nFull UA: ${ua}\n` +
                    `Sizes - \ninnerWidth: ${sizes.width}\ninnerHeight: ${sizes.height}\n dpr: ${sizes.dpr}`;
            </script>
            <!-- EOF WebView Checker -->
        <div class="color-test">

            <div style="
                        width: 200px; height:200px;
                        padding: 1rem;
                        background-color: var(--hps-ivory-2);
                        border: 1px solid var(--hps-gold);
                        border-radius: 10px;
                        color: var(--hps-purple);
                        display: inline-block;
            ">
                hps-ivory-2
            </div>

            <div style="
                        width: 200px; height:200px;
                        padding: 1rem;
                        background-color: var(--hps-ivory-3);
                        border: 1px solid var(--hps-gold);
                        border-radius: 10px;
                        color: var(--hps-purple);
                        display: inline-block;
            ">
                hps-ivory-3
            </div>
        </div>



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
                    <h2
                        class="room-display__title"
                        data-room-title
                    ></h2>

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