<?php

$slides = $snapshot['data']['slides'];
$hasMultipleSlides = count($slides) > 1;

?>

<main
    id="display-main-content"
    class="gallery-player <?php echo $hasMultipleSlides ? 'gallery-player--deck' : ''; ?>"
    data-display-component="gallery"
    data-display-url="/display/galleryData"
    data-display-revision="<?php echo htmlspecialchars(
        $snapshot['revision'],
        ENT_QUOTES,
        'UTF-8'
    ); ?>"
    data-layout="<?php echo htmlspecialchars(
            $snapshot['data']['layout'],
            ENT_QUOTES,
            'UTF-8'
    ); ?>"
>
    <div class="gallery-stage" data-gallery-stage>
        <?php foreach ($slides as $index => $slide): ?>
            <div
                class="gallery-card"
                data-gallery-card
                data-slide-id="<?php echo htmlspecialchars(
                    $slide['id'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                data-state="<?php echo match ($index) {
                    0 => 'front',
                    1 => 'back',
                    default => 'hidden',
                }; ?>"
            >
                <img
                    src="<?php echo htmlspecialchars(
                        $slide['url'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    alt=""
                    draggable="false"
                >
            </div>
        <?php endforeach; ?>
    </div>

    <div
        class="gallery-progress"
        data-gallery-progress
        aria-hidden="true"
        hidden
    >
        <span data-gallery-progress-fill></span>
    </div>

    <script type="application/json" data-gallery-initial>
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