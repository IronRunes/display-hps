<main id="main-content">
    <section class="">
        <h1><?php echo $title; ?> <span class="hilite"><?php echo $clock->label; ?></span></h1>
        <?php partial('messages'); ?>
        <form method="post" action="/clocks/save/<?php echo $clock->idclock; ?>" class="small validate hps-form" novalidate>
            <?php csrf(); ?>
            <?php idfield($clock->idclock); ?>
            <div class="form-content">
                <div class="form-group">
                    <label for="label">Etichetta</label>
                    <input type="text" name="label" id="label" required value="<?php echo $clock->label; ?>">
                    <div class="user-invalid-error"></div>
                </div>
                <div class="form-group">
                    <label for="timezone">Fuso Orario</label>

                    <select  name="timezone" id="timezone" required size="8">
                        <?php foreach($timezones as $timezone): ?>
                        <option value="<?php echo htmlspecialchars($timezone, ENT_QUOTES, 'UTF-8'); ?>" <?php echo  $clock->timezone === $timezone ? 'selected' : '' ?>>
                            <?php echo htmlspecialchars($timezone, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="user-invalid-error"></div>
                </div>
                <div class="from-group">
                    <label for="clock-skin">Stile del quadrante</label>

                    <select id="clock-skin" name="skin" required>
                        <?php foreach ($skins as $value => $label): ?>
                            <option
                                    value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo $clock->skin === $value ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <div class="visibility-control">
                        <label class="visibility-switch" for="is_visible">
                            <input type="checkbox" role="switch" id="is_visible" name="is_visible" value="1" aria-describedby="visibility-help" <?php echo (int) $clock->is_visible === 1 ? 'checked' : '' ?>>
                            <span class="visibility-switch__track" aria-hidden="true"></span>
                            <span class="visibility-switch__label">Mostra sul pannello</span>
                            <span class="visibility-switch__status" aria-hidden="true">
                                <span class="when-hidden">Nascosto</span>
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
                <a href="/clocks" class="btn">Torna alla Gestione Orologi <span class="stitch stitch--arrow"></span></a>
            </div>
        </form>

    </section>
</main>