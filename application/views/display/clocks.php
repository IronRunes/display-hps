<?php

use Loom73\Brocade\Svg;

$skins = [
    'round' => 'clocks/round.svg',
    'square' => 'clocks/square.svg',
];

?>

<?php if ($clocks_available): ?>
    <?php $clocks = $snapshot['data']['clocks']; ?>

    <main
        id="display-main-content"
        class="clocks-display"
        data-display-component="clocks"
        data-display-url="/display/clocksData"
        data-display-revision="<?php echo htmlspecialchars(
            $snapshot['revision'],
            ENT_QUOTES,
            'UTF-8'
        ); ?>"
    >

        <div class="clocks-display__grid" data-clocks-grid>
            <?php foreach ($clocks as $clock): ?>
                <article
                    class="display-clock"
                    data-clock-card
                    data-clock-id="<?php echo htmlspecialchars(
                        $clock['id'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    data-clock-timezone="<?php echo htmlspecialchars(
                        $clock['timezone'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    data-clock-skin="<?php echo htmlspecialchars(
                        $clock['skin'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                >
                    <div class="display-clock__dial" data-clock-dial-container>
                        <?php echo Svg::inline($skins[$clock['skin']]); ?>

                    </div>
                    <h2 class="display-clock__label" data-clock-label>
                        <?php echo htmlspecialchars(
                                $clock['label'],
                                ENT_QUOTES,
                                'UTF-8'
                        ); ?>
                    </h2>


                </article>
            <?php endforeach; ?>
        </div>

        <p
            class="clocks-display__empty"
            data-clocks-empty
            <?php echo $clocks !== [] ? 'hidden' : ''; ?>
        >
            Nessun orologio da visualizzare.
        </p>

        <template data-clock-card-template>
            <article class="display-clock" data-clock-card>
                <div
                    class="display-clock__dial"
                    data-clock-dial-container
                ></div>

                <h2 class="display-clock__label" data-clock-label></h2>
            </article>
        </template>

        <?php foreach ($skins as $skin => $file): ?>
            <template
                data-clock-skin-template="<?php echo htmlspecialchars(
                    $skin,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >
                <?php echo Svg::inline($file); ?>
            </template>
        <?php endforeach; ?>

        <script type="application/json" data-clocks-initial>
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
    <main id="display-main-content" class="clocks-unavailable">
        <p>Gli orologi sono temporaneamente indisponibili.</p>
    </main>
<?php endif; ?>
