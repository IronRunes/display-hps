<?php if ($weather_available): ?>
    <main
            id="display-main-content"
            class="weather-display"
            data-display-component="weather"
            data-display-url="/display/weatherData"
            data-display-revision="<?= htmlspecialchars(
                    $snapshot['revision'],
                    ENT_QUOTES,
                    'UTF-8'
            ) ?>"
    >
        <div class="weather-display__content">

            <section class="weather-current" aria-label="Condizioni attuali a Roma">
                <h1 class="weather-current__date" data-weather-date></h1>
                <p class="weather-current__temperature" data-weather-temperature></p>
                <p class="weather-current__range">
                    MAX: <span data-weather-max></span>
                    MIN: <span data-weather-min></span>
                </p>
                <img class="weather-current__icon" data-weather-icon alt="" hidden >
            </section>

            <section
                    class="weather-hours"
                    aria-label="Previsioni per le prossime otto ore"
            >
                <ol
                        class="weather-hours__list"
                        data-weather-hours
                ></ol>
            </section>

            <section
                    class="weather-days"
                    aria-label="Previsioni per i prossimi due giorni"
                    data-weather-days
            ></section>

        </div>

        <template data-weather-hour-template>
            <li class="weather-hour">
                <time data-hour-time></time>

                <img
                        class="weather-hour__icon"
                        data-hour-icon
                        alt=""
                >

                <span
                        class="weather-hour__rain"
                        data-hour-rain
                ></span>

                <span
                        class="weather-hour__temperature"
                        data-hour-temperature
                ></span>
            </li>
        </template>

        <template data-weather-day-template>
            <article class="weather-day">
                <div class="weather-day__summary">
                    <h2 data-day-date></h2>

                    <p
                            class="weather-day__temperature"
                            data-day-temperature
                    ></p>

                    <p class="weather-day__range">
                        MAX: <span data-day-max></span>
                        MIN: <span data-day-min></span>
                    </p>

                    <img
                            class="weather-day__icon"
                            data-day-icon
                            alt=""
                    >
                </div>

                <ol
                        class="weather-day__slots"
                        data-day-slots
                ></ol>
            </article>
        </template>

        <template data-weather-slot-template>
            <li class="weather-slot">
                <time data-slot-time></time>
                <img data-slot-icon alt="">
                <span data-slot-temperature></span>
            </li>
        </template>

        <script type="application/json" data-weather-initial>
            <?= json_encode(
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
    <main id="main-content" class="weather-unavailable">
        <p>Le informazioni meteo sono temporaneamente indisponibili.</p>
    </main>
<?php endif; ?>