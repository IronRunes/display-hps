<main id="main-content">
    <section class="">
        <h1><?php echo $title; ?></h1>

        <?php partial('messages'); ?>

        <p class="helper"></p>
        <table id="room-list-table"
               data-table
               data-table-page-size="5">
            <thead>
            <tr>
                <th aria-sort="none"><button type="button" data-table-sort="text">Sala</button></th>
                <th aria-sort="none"><button type="button" data-table-sort="text">Evento</button></th>
                <th aria-sort="none"><button type="button" data-table-sort="date">Data</button></th>
                <th aria-sort="none"><button type="button" data-table-sort="text">Orari</button></th>
                <th aria-sort="none"><button type="button" data-table-sort="text">Visibilità</button></th>
                <th>Ordina</th>
            </tr>
            </thead>
            <tbody>
            <?php

            foreach($rooms as $index => $room):

            ?>
            <tr>
                <td><a href="/rooms/edit/<?php echo $room->idroom; ?>"><?php echo $room->name; ?></a></td>
                <td><?php echo $room->event_title; ?></td>
                <td><?php echo $room->event_date; ?></td>
                <td><?php echo $room->event_start_time . ' - ' . $room->event_end_time; ?></td>
                <td class="full-cell element-visibility-<?php echo $room->is_visible; ?>"><?php echo $room->is_visible > 0 ? 'SALA VISIBILE' : 'SALA NASCOSTA'; ?></td>
                <td>
                    <form method="post" action="/rooms/move/<?php echo (int) $room->idroom ?>" class="object-ordering">
                    <?php csrf(); ?>
                    <button type="submit" name="direction" value="up" aria-label="Sposta su <?php echo htmlspecialchars($room->name, ENT_QUOTES, 'UTF-8' ) ?>"  <?php echo $index === 0 ? 'disabled' : '' ?>>
                        <span class="stitch stitch--arrow stitch r270"><span class="sr-only">Sposta su</span>
                    </button>
                    <button type="submit" name="direction" value="down" aria-label="Sposta giù <?php echo htmlspecialchars( $room->name, ENT_QUOTES, 'UTF-8' ) ?>" <?php echo $index === count($rooms) - 1 ? 'disabled' : '' ?>>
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
