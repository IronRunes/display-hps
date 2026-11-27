export class WeatherDisplay {
    constructor(root) {
        this.root = root;
        this.timer = null;

        this.hourTemplate = root.querySelector(
            '[data-weather-hour-template]'
        );

        this.dayTemplate = root.querySelector(
            '[data-weather-day-template]'
        );

        this.slotTemplate = root.querySelector(
            '[data-weather-slot-template]'
        );

        const initial = JSON.parse(
            root.querySelector('[data-weather-initial]').textContent
        );

        this.update(initial.data);
    }

    update(data) {
        if (
            !data
            || typeof data.timezone !== 'string'
            || !data.current
            || !Array.isArray(data.hours)
            || !Array.isArray(data.days)
            || !Array.isArray(data.astronomy)
        ) {
            throw new Error('Snapshot meteo non valido.');
        }

        const options = { timeZone: data.timezone };

        this.dateFormatter = new Intl.DateTimeFormat('it-IT', {
            ...options,
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });

        this.timeFormatter = new Intl.DateTimeFormat('it-IT', {
            ...options,
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        });

        this.keyFormatter = new Intl.DateTimeFormat('en-GB', {
            ...options,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
        });

        this.data = data;
        this.render();
    }

    start() {
        this.stop();

        const tick = () => {
            this.render();

            // Riallineamento al cambio del minuto.
            this.timer = window.setTimeout(
                tick,
                60000 - (Date.now() % 60000)
            );
        };

        tick();
    }

    stop() {
        window.clearTimeout(this.timer);
        this.timer = null;
    }

    render() {
        const now = Date.now() / 1000;
        const today = this.dateKey(now);
        const todayForecast = this.data.days.find(
            day => day.date === today
        );

        this.text(
            this.root,
            '[data-weather-date]',
            this.dateFormatter.format(new Date(now * 1000))
        );

        this.text(
            this.root,
            '[data-weather-temperature]',
            this.temperature(this.data.current.temp_c)
        );

        this.text(
            this.root,
            '[data-weather-max]',
            this.temperature(todayForecast?.maxtemp_c)
        );

        this.text(
            this.root,
            '[data-weather-min]',
            this.temperature(todayForecast?.mintemp_c)
        );

        this.icon(
            this.root.querySelector('[data-weather-icon]'),
            this.data.current.condition
        );

        this.renderHours(now);
        this.renderDays(today);
        this.renderPeriod(now);

        this.root.dataset.stale = String(this.data.stale);
    }

    renderHours(now) {
        const fragment = document.createDocumentFragment();

        const hours = this.data.hours
            .filter(hour => hour.time_epoch > now)
            .slice(0, 8);

        for (const hour of hours) {
            const item = this.hourTemplate.content
                .firstElementChild.cloneNode(true);

            this.time(
                item.querySelector('[data-hour-time]'),
                hour.time_epoch
            );

            this.icon(
                item.querySelector('[data-hour-icon]'),
                hour.condition
            );

            this.text(
                item,
                '[data-hour-temperature]',
                this.temperature(hour.temp_c)
            );

            const rain = item.querySelector('[data-hour-rain]');
            const hasRain = Number.isFinite(hour.chance_of_rain);

            rain.textContent = hasRain
                ? `${hour.chance_of_rain}%`
                : '';

            rain.setAttribute(
                'aria-label',
                hasRain
                    ? `Probabilità di pioggia: ${hour.chance_of_rain}%`
                    : 'Probabilità di pioggia non disponibile'
            );

            fragment.append(item);
        }

        this.root.querySelector('[data-weather-hours]')
            .replaceChildren(fragment);
    }

    renderDays(today) {
        const fragment = document.createDocumentFragment();

        const days = this.data.days
            .filter(day => day.date > today)
            .slice(0, 2);

        for (const day of days) {
            const item = this.dayTemplate.content
                .firstElementChild.cloneNode(true);

            // La data del riepilogo non deve slittare per effetto del fuso.
            const date = new Date(`${day.date}T12:00:00Z`);

            const label = new Intl.DateTimeFormat('it-IT', {
                timeZone: 'UTC',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
            }).format(date);

            this.text(item, '[data-day-date]', label);

            this.text(
                item,
                '[data-day-temperature]',
                this.temperature(day.avgtemp_c)
            );

            this.text(
                item,
                '[data-day-max]',
                this.temperature(day.maxtemp_c)
            );

            this.text(
                item,
                '[data-day-min]',
                this.temperature(day.mintemp_c)
            );

            this.icon(
                item.querySelector('[data-day-icon]'),
                day.condition
            );

            const slots = item.querySelector('[data-day-slots]');

            for (const hour of this.data.hours) {
                if (this.dateKey(hour.time_epoch) !== day.date) {
                    continue;
                }

                const label = this.timeFormatter.format(
                    new Date(hour.time_epoch * 1000)
                );

                if (!['06:00', '12:00', '18:00', '23:00'].includes(label)) {
                    continue;
                }

                const slot = this.slotTemplate.content
                    .firstElementChild.cloneNode(true);

                this.time(
                    slot.querySelector('[data-slot-time]'),
                    hour.time_epoch
                );

                this.icon(
                    slot.querySelector('[data-slot-icon]'),
                    hour.condition
                );

                this.text(
                    slot,
                    '[data-slot-temperature]',
                    this.temperature(hour.temp_c)
                );

                slots.append(slot);
            }

            fragment.append(item);
        }

        this.root.querySelector('[data-weather-days]')
            .replaceChildren(fragment);
    }

    renderPeriod(now) {
        const day = this.data.astronomy.find(
            item => now >= item.day_start_epoch
                && now < item.day_end_epoch
        );

        if (!day) {
            // Non deduciamo il periodo da dati di un altro giorno.
            delete this.root.dataset.period;
            return;
        }

        const isDay = now >= day.sunrise_epoch
            && now < day.sunset_epoch;

        this.root.dataset.period = isDay ? 'day' : 'night';
    }

    dateKey(timestamp) {
        const parts = this.keyFormatter.formatToParts(
            new Date(timestamp * 1000)
        );

        const values = {};

        for (const part of parts) {
            values[part.type] = part.value;
        }

        return `${values.year}-${values.month}-${values.day}`;
    }

    temperature(value) {
        return Number.isFinite(value)
            ? `${Math.round(value)}°`
            : '—';
    }

    text(parent, selector, value) {
        parent.querySelector(selector).textContent = value;
    }

    time(element, timestamp) {
        const date = new Date(timestamp * 1000);

        element.dateTime = date.toISOString();
        element.textContent = this.timeFormatter.format(date);
    }

    icon(element, condition) {
        const source = condition?.icon;
        let url = null;

        if (typeof source === 'string' && source !== '') {
            const candidate = new URL(
                source.startsWith('//') ? `https:${source}` : source,
                window.location.origin
            );

            if (candidate.protocol === 'https:') {
                url = candidate.href;
            }
        }

        element.hidden = url === null;
        element.alt = condition?.text ?? '';

        if (url !== null) {
            element.src = url;
        } else {
            element.removeAttribute('src');
        }
    }
}