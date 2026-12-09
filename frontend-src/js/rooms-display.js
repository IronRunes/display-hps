import { RoomDisplay } from './room-display.js';

export class RoomsDisplay {
    constructor(root) {
        this.root = root;
        this.list = root.querySelector('[data-rooms-list]');
        this.empty = root.querySelector('[data-rooms-empty]');
        this.template = root.querySelector('[data-room-card-template]');

        const initial = JSON.parse(
            root.querySelector('[data-rooms-initial]').textContent
        );

        this.fitFrame = null;
        this.update(initial.data);

        this.resizeObserver = new ResizeObserver(() => {
            this.scheduleTitleFit();
        });

        this.resizeObserver.observe(this.root);

        document.fonts.ready.then(() => {
            this.scheduleTitleFit();
        });
    }

    update(data) {
        if (!data || !Array.isArray(data.rooms)) {
            throw new Error('Snapshot delle sale non valido.');
        }

        const fragment = document.createDocumentFragment();
        const ids = new Set();

        for (const room of data.rooms) {
            if (
                !room
                || typeof room.id !== 'string'
                || room.id === ''
                || ids.has(room.id)
            ) {
                throw new Error('Identificativo della sala non valido.');
            }

            ids.add(room.id);

            const card = this.template.content
                .firstElementChild.cloneNode(true);

            card.dataset.roomId = room.id;

            new RoomDisplay(card, { room });

            fragment.append(card);

            this.empty.hidden = data.rooms.length > 0;
            this.root.dataset.roomCount = String(data.rooms.length);

            this.scheduleTitleFit();
        }

        // Aggiorniamo la pagina solo dopo aver preparato tutte le sale.
        this.list.replaceChildren(fragment);

        this.empty.hidden = data.rooms.length > 0;
        this.root.dataset.roomCount = String(data.rooms.length);
    }

    scheduleTitleFit() {
        // Raggruppiamo eventuali richieste nello stesso frame.
        if (this.fitFrame !== null) return;

        this.fitFrame = requestAnimationFrame(() => {
            this.fitFrame = null;
            this.fitTitles();
        });
    }

    fitTitles() {
        for (const card of this.list.children) {
            const title = card.querySelector('[data-room-title]');
            const box = card.querySelector('.room-display__title-box');

            this.fitTitle(title, box);
        }
    }

    fitTitle(title, box) {
        if (!title || !box) return false;

        const availableWidth = box.clientWidth;
        const availableHeight = box.clientHeight;

        // Il componente potrebbe essere ancora nascosto o fuori dal DOM.
        if (availableWidth <= 0 || availableHeight <= 0) {
            return false;
        }

        const styles = getComputedStyle(box);

        const readSize = (property, fallback) => {
            const value = Number.parseFloat(
                styles.getPropertyValue(property)
            );

            return Number.isFinite(value) && value > 0
                ? value
                : fallback;
        };

        // Le custom properties sono espresse in px.
        const min = Math.ceil(readSize('--room-title-min', 20));
        const max = Math.max(
            min,
            Math.floor(readSize('--room-title-max', 80))
        );

        const setSize = size => {
            title.style.fontSize = `${size}px`;
        };

        const fits = () => {
            return (
                title.scrollWidth <= availableWidth &&
                title.scrollHeight <= availableHeight
            );
        };

        delete box.dataset.titleOverflow;

        // Prima proviamo direttamente la dimensione massima.
        setSize(max);

        if (fits()) return true;

        // Se non entra nemmeno al minimo, conserviamo la leggibilità.
        setSize(min);

        if (!fits()) {
            box.dataset.titleOverflow = 'true';
            return false;
        }

        // Ricerca binaria: troviamo il massimo font che entra.
        let lower = min;
        let upper = max;

        while (upper - lower > 1) {
            const candidate = Math.floor((lower + upper) / 2);

            setSize(candidate);

            if (fits()) {
                lower = candidate;
            } else {
                upper = candidate;
            }
        }

        setSize(lower);

        return true;
    }
}