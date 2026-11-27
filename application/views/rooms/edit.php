<main id="main-content">
    <section class="">
        <h1><?php echo $title; ?></h1>
        <?php partial('messages'); ?>
        <form method="post" action="/rooms/save/<?php echo $room->idroom; ?>" class="small validate hps-form" novalidate>
            <?php csrf(); ?>
            <?php idfield($room->idroom); ?>
            <div class="form-content">
                <div class="form-group">
                    <label for="event_title">Titolo Evento</label>
                    <input type="text" name="event_title" id="event_title" required value="<?php echo $room->event_title; ?>">
                    <div class="user-invalid-error"></div>
                </div>
                <div class="form-group">
                    <label for="event_date">Data</label>
                    <input type="date" name="event_date" id="event_date" required value="<?php echo $room->event_date; ?>">
                </div>
                <div class="form-group">
                    <label for="event_description">Descrizione dell'Evento</label>
                    <textarea name="event_description" rows="7" id="event_description" data-formatting="basic"><?php echo $room->event_description; ?></textarea>
                </div>

                <div class="form-group">
                    <label for="event_start_time">Orario d'inizio</label>
                    <input type="time" name="event_start_time" id="event_start_time" step="60" min="00:00" max="24:00" value="<?php echo $room->event_start_time; ?>">
                </div>
                <div class="form-group">
                    <label for="event_end_time">Orario di fine</label>
                    <input type="time" name="event_end_time" id="event_end_time" step="60" min="00:00" max="24:00" value="<?php echo $room->event_end_time; ?>">
                </div>
                <div class="form-group">
                    <div class="visibility-control">
                        <label class="visibility-switch" for="is_visible">
                            <input
                                type="checkbox"
                                role="switch"
                                id="is_visible"
                                name="is_visible"
                                value="1"
                                aria-describedby="visibility-help"
                                <?= (int) $room->is_visible === 1 ? 'checked' : '' ?>
                            >

                            <span class="visibility-switch__track" aria-hidden="true"></span>
                            <span class="visibility-switch__label">
                                Mostra sul pannello
                            </span>
                            <span class="visibility-switch__status" aria-hidden="true">
                                <span class="when-hidden">Nascosta</span>
                                <span class="when-visible">Visibile</span>
                            </span>
                        </label>

                        <small id="visibility-help">
                            La modifica sarà applicata al salvataggio.
                        </small>
                    </div>
                </div>
            </div>
            <div class="form-footer">
                <button type="submit"><?php echo FE_LABELS['LBL_SAVE']; ?> <i class="stitch stitch--save "></i></button>
                <a href="/rooms" class="btn">Torna alla Gestione Sale <span class="stitch stitch--arrow"></span></a>
            </div>
        </form>

    </section>
</main>