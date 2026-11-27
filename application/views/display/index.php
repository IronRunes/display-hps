<main id="main-content">
    <section class="page-header">
    <h1>Contenuti per il display</h1>
    <p>
        Copia l’indirizzo del contenuto e inseriscilo in un riquadro
        web del programma HikCentral FocSign.
        La disposizione dei riquadri si gestisce in FocSign.
    </p>
    </section>

    <?php foreach ($endpoints as $index => $endpoint): ?>
        <section class="panel-endpoint card">
            <header>
            <h2><?php echo htmlspecialchars(
                    $endpoint['label'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?></h2>

            <p><?php echo htmlspecialchars(
                    $endpoint['description'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?></p>
            </header>
            <div class="grid grid-3">
                <label for="endpoint-<?php echo (int) $index; ?>">Indirizzo da copiare</label>

                <div class="endpoint-copy" data-copy-url>
                    <input type="url" id="endpoint-<?php echo (int) $index; ?>" value="<?php echo htmlspecialchars( $endpoint['url'], ENT_QUOTES, ); ?>"  readonly spellcheck="false" data-copy-url-input>
                    <button type="button" class="button" data-copy-url-button hidden><span class="stitch stitch--copy"></span> Copia indirizzo</button>
                    <small data-copy-url-message role="status"></small>
                </div>
                <div>
                    <a href="<?php echo htmlspecialchars( $endpoint['url'],ENT_QUOTES,'UTF-8'); ?>" target="_blank" rel="noopener" class="button">
                        <span class="stitch stitch--view"></span> Apri anteprima
                    </a>
                    <?php if(!is_null($endpoint['edit'])): ?>
                    <a href="<?php echo htmlspecialchars( $endpoint['edit'],ENT_QUOTES,'UTF-8'); ?>" target="_blank" rel="noopener" class="button">
                        <span class="stitch stitch--pencil"></span> Modifica
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endforeach; ?>
</main>