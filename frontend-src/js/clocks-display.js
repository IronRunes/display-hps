export class ClocksDisplay {
    constructor(root) {
        this.root = root;
        this.grid = root.querySelector('[data-clocks-grid]');
        this.empty = root.querySelector('[data-clocks-empty]');
        this.cardTemplate = root.querySelector(
            '[data-clock-card-template]'
        );

        this.skinTemplates = new Map();
        this.clocks = [];
        this.timer = null;

        for (const template of root.querySelectorAll(
            '[data-clock-skin-template]'
        )) {
            this.skinTemplates.set(
                template.dataset.clockSkinTemplate,
                template
            );
        }

        const initial = JSON.parse(
            root.querySelector('[data-clocks-initial]').textContent
        );

        this.update(initial.data);
    }

    update(data) {
        if (
            !data
            || !Array.isArray(data.clocks)
            || data.clocks.length > 6
        ) {
            throw new Error('Snapshot degli orologi non valido.');
        }

        const fragment = document.createDocumentFragment();
        const clocks = [];
        const ids = new Set();

        for (const clock of data.clocks) {
            if (
                typeof clock.id !== 'string'
                || clock.id === ''
                || ids.has(clock.id)
                || typeof clock.label !== 'string'
                || typeof clock.timezone !== 'string'
                || !this.skinTemplates.has(clock.skin)
            ) {
                throw new Error('Configurazione dell’orologio non valida.');
            }

            ids.add(clock.id);

            // Il costruttore verifica anche la validità del fuso.
            const formatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: clock.timezone,
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23',
            });

            const card = this.cardTemplate.content
                .firstElementChild.cloneNode(true);

            card.dataset.clockId = clock.id;
            card.dataset.clockTimezone = clock.timezone;
            card.dataset.clockSkin = clock.skin;

            card.querySelector('[data-clock-label]')
                .textContent = clock.label;

            const dial = card.querySelector(
                '[data-clock-dial-container]'
            );

            const svg = this.skinTemplates.get(clock.skin)
                .content.firstElementChild.cloneNode(true);

            const hourHand = svg.querySelector('[data-clock-hour]');
            const minuteHand = svg.querySelector('[data-clock-minute]');

            if (!hourHand || !minuteHand) {
                throw new Error(
                    `Lancette mancanti nella skin "${clock.skin}".`
                );
            }

            svg.setAttribute('aria-hidden', 'true');
            svg.setAttribute('focusable', 'false');

            dial.setAttribute('role', 'img');
            dial.prepend(svg);

            clocks.push({
                label: clock.label,
                formatter,
                dial,
                hourHand,
                minuteHand,
            });

            fragment.append(card);
        }

        // Sostituiamo le card solo dopo averle preparate tutte.
        this.grid.replaceChildren(fragment);
        this.clocks = clocks;

        this.empty.hidden = clocks.length > 0;
        this.root.dataset.clockCount = String(clocks.length);

        this.render();
    }

    start() {
        this.stop();

        const tick = () => {
            this.render();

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
        const now = new Date();

        for (const clock of this.clocks) {
            const values = {};

            for (const part of clock.formatter.formatToParts(now)) {
                values[part.type] = part.value;
            }

            const hours = Number(values.hour);
            const minutes = Number(values.minute);

            const minuteAngle = minutes * 6;
            const hourAngle = (hours % 12) * 30 + minutes * 0.5;

            clock.hourHand.setAttribute(
                'transform',
                `rotate(${hourAngle} 200 200)`
            );

            clock.minuteHand.setAttribute(
                'transform',
                `rotate(${minuteAngle} 200 200)`
            );

            clock.dial.setAttribute(
                'aria-label',
                `${clock.label}: ${values.hour}:${values.minute}`
            );
        }
    }
}