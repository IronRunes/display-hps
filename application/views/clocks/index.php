<main id="main-content">
    <section class="">
        <h1><?php echo $title; ?></h1>

        <?php partial('messages'); ?>

        <p class="helper"></p>
        <table id="clocks-list-table" data-table data-table-page-size="6">
            <thead>
            <tr>
                <th aria-sort="none"><button type="button" data-table-sort="text">Etichetta</button></th>
                <th aria-sort="none"><button type="button" data-table-sort="text">Fuso Orario</button></th>
                <th aria-sort="none"><button type="button" data-table-sort="text">Quadrante</button></th>
                <th aria-sort="none"><button type="button" data-table-sort="text">Visibilità</button></th>
                <th class="td-align-end">Ordina</th>
            </tr>
            </thead>
            <tbody>
            <?php
            foreach($clocks as $index => $clock):
            ?>
                <tr>
                    <td><a href="/clocks/edit/<?php echo $clock->idclock; ?>"><?php echo $clock->label; ?></a></td>
                    <td><?php echo $clock->timezone; ?></td>
                    <td>
                        <?php echo htmlspecialchars(
                                $skins[$clock->skin] ?? 'Non riconosciuto',
                                ENT_QUOTES,
                                'UTF-8'
                        ); ?>
                    </td>
                    <td class="full-cell element-visibility-<?php echo $clock->is_visible; ?>"><?php echo $clock->is_visible > 0 ? 'OROLOGIO VISIBILE' : 'OROLOGIO NASCOSTo'; ?></td>
                    <td>
                        <form method="post" action="/clocks/move/<?php echo (int) $clock->idclock ?>" class="object-ordering">
                            <?php csrf(); ?>
                            <button type="submit" name="direction" value="up" aria-label="Sposta su <?php echo htmlspecialchars($clock->label, ENT_QUOTES, 'UTF-8' ) ?>"  <?php echo $index === 0 ? 'disabled' : '' ?>>
                                <span class="stitch stitch--arrow stitch r270"><span class="sr-only">Sposta su</span>
                            </button>
                            <button type="submit" name="direction" value="down" aria-label="Sposta giù <?= htmlspecialchars( $clock->label, ENT_QUOTES, 'UTF-8' ) ?>" <?php echo $index === count($clocks) - 1 ? 'disabled' : '' ?>>
                                <span class="stitch stitch--arrow stitch r90"><span class="sr-only">Sposta giù</span>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php
            endforeach;
            ?>
            </tbody>
        </table>

    </section>
</main>

