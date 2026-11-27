<?php
$escape = static function (mixed $value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};
?>

<main id="main-content">
    <section>
        <h1><?php echo $escape($title) ?></h1>
        <?php partial('messages'); ?>
    </section>
    <section class="grid grid-2 with-gap">
        <div>
            <form
                method="post"
                action="/gallery/upload"
                enctype="multipart/form-data"
                class="hps-form"
            >
                <fieldset>
                    <legend>Carica Immagine</legend>
                    <?php csrf(); ?>

                    <div class="form-content">
                        <div class="form-group">
                            <label for="gallery-image">
                                Immagine PNG/JPEG
                            </label>

                            <input
                                type="file"
                                id="gallery-image"
                                name="image"
                                accept="image/jpeg,image/png,image/webp"
                                required
                            >
                            <small class="gallery-layout-help">
                                <span class="stitch stitch--info"></span>
                                Peso massimo: XXX Mb - Formati permessi: JPG, PNG, WebP. La gallery prevede l'uso di immagini in formato A4 (210x297). Queste possono essere orientate verticalmente o orizzontalmente.
                            </small>
                        </div>
                    </div>
                    <div class="form-footer">
                        <button type="submit">
                            <span class="stitch stitch--download r180"></span> Carica Immagine
                        </button>
                    </div>
                </fieldset>
            </form>
        </div>
        <div>
            <form method="post" action="/gallery/settings" class="hps-form">
                <fieldset>
                    <legend>Impostazioni</legend>
                    <?php csrf(); ?>
                    <div class="form-content grid grid-2">
                        <div class="grid grid-2 with-gap">
                            <div class="" style="display: grid; grid-template-columns: 1fr;">
                                <label for="slide-duration">Durata di ogni slide (<output for="slide-duration" id="slide-duration-value"></output>)</label>
                                <input
                                        type="range"
                                        id="slide-duration"
                                        name="slide_duration_seconds"
                                        min="5"
                                        max="300"
                                        step="1"
                                        value="<?php echo (int) $gallerySettings->slide_duration_seconds; ?>"
                                        aria-describedby="slide-duration-help"
                                        required
                                >
                                <script>
                                    /** Aggiorna il valore in secondi mostrato nella label **/
                                    (() => {
                                        const input = document.getElementById('slide-duration');
                                        const output = document.getElementById('slide-duration-value');

                                        const updateValue = () => {
                                            output.textContent = `${input.value} secondi`;
                                        };

                                        input.addEventListener('input', updateValue);
                                        updateValue();
                                    })();
                                </script>
                                <small class="gallery-layout-help">
                                    <span class="stitch stitch--info"></span>
                                    Tempo di visualizzazione di ciascuna immagine:
                                    da 5 a 300 secondi. La durata si applica a tutte le slide.
                                </small>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr;">
                                <label for="gallery-layout">Formato della gallery</label>
                                <select
                                        id="gallery-layout"
                                        name="layout"
                                        aria-describedby="gallery-layout-help"
                                        required
                                >
                                    <?php foreach ($layouts as $value => $label): ?>
                                        <option
                                                value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"
                                                <?php echo $gallerySettings->layout === $value ? 'selected' : '' ?>
                                        >
                                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="gallery-layout-help">
                                    <span class="stitch stitch--info"></span> Il formato si applica a tutte le slide.
                                    Carica e attiva immagini coerenti con l’orientamento selezionato.
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="form-footer">
                        <button type="submit">
                            <span class="stitch stitch--save"></span> Salva Impostazioni
                        </button>
                    </div>
                </fieldset>
            </form>
        </div>
    </section>

    <section>
        <h2>Immagini caricate</h2>

        <?php if (!$images): ?>
            <p>La gallery non contiene ancora immagini.</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th scope="col">Posizione</th>
                    <th scope="col">Anteprima</th>
                    <th scope="col">File</th>
                    <th scope="col">Originale</th>
                    <th scope="col">WebP</th>
                    <th scope="col">Pubblicazione</th>
                    <th scope="col" class="td-align-end">Posizione</th>
                    <th scope="col" class="td-align-end">Rimuovi</th>
                </tr>
                </thead>

                <tbody>
                <?php foreach ($images as $index => $image): ?>
                    <tr>
                        <td>
                            <?php echo (int) $image->display_order ?>
                        </td>
                        <td>
                            <img
                                    class="gallery-thumbnail <?php echo (int) $image->is_visible === 1 ? 'is_visible' : '' ?>"
                                    src="/asset/view/<?php echo htmlspecialchars(
                                            $image->display_uuid,
                                            ENT_QUOTES,
                                            'UTF-8'
                                    ) ?>"
                                    alt=""
                                    loading="lazy"
                                    decoding="async"
                            >
                        </td>

                        <td>
                            <?php echo $escape($image->original_name) ?>
                        </td>
                        <td>
                            <?php echo $escape(number_format(
                                $image->original_size_bytes / 1024,
                                1,
                                ',',
                                '.'
                            )) ?> KiB
                        </td>
                        <td>
                            <?php echo $escape(number_format(
                                $image->display_size_bytes / 1024,
                                1,
                                ',',
                                '.'
                            )) ?> KiB
                        </td>
                        <td>
                            <form method="post" action="/gallery/visibility/<?php echo (int) $image->idgallery_image ?>" data-gallery-visibility>
                                <?php csrf(); ?>

                                <div class="visibility-control">
                                    <label class="visibility-switch" for="is_visible-<?php echo (int) $image->idgallery_image ?>">
                                        <input type="hidden" name="is_visible" value="0">
                                        <input
                                                type="checkbox"
                                                role="switch"
                                                id="is_visible-<?php echo (int) $image->idgallery_image ?>"
                                                name="is_visible"
                                                value="1"
                                                aria-describedby="visibility-help"
                                                <?php echo (int) $image->is_visible === 1 ? 'checked' : '' ?>
                                        >

                                        <span class="visibility-switch__track" aria-hidden="true"></span>
                                        <span class="visibility-switch__label">
                                Mostra sul pannello
                            </span>
                                        <span class="visibility-switch__status" aria-hidden="true">
                                <span class="sr-only when-hidden">Nascosta</span>
                                <span class="sr-only when-visible">Visibile</span>
                            </span>
                                    </label>

                                    <small
                                            data-visibility-message
                                            role="status"
                                            aria-live="polite"
                                    ></small>
                                </div>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="/gallery/move/<?php echo (int) $image->idgallery_image ?>" class="object-ordering">
                                <?php csrf(); ?>
                                <button
                                        type="submit"
                                        name="direction"
                                        value="up"
                                        aria-label="Sposta la slide verso l’alto"
                                        <?php echo $index === 0 ? 'disabled' : '' ?>
                                >
                                    <span class="stitch stitch--arrow stitch r270"><span class="sr-only">Sposta su</span>
                                </button>

                                <button
                                        type="submit"
                                        name="direction"
                                        value="down"
                                        aria-label="Sposta la slide verso il basso"
                                        <?php echo $index === count($images) - 1 ? 'disabled' : '' ?>
                                >
                                    <span class="stitch stitch--arrow stitch r90"><span class="sr-only">Sposta giù</span>
                                </button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="/gallery/remove/<?php echo (int) $image->idgallery_image ?>" class="object-ordering">
                                <?php csrf(); ?>

                                <button type="submit">
                                    <span class="stitch stitch--bin"></span><span class="sr-only">Elimina definitivamente</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>