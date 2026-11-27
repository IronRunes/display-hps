import { GalleryPlayer } from "./gallery-player";
import { WeatherDisplay } from './weather-display.js';
import { ClocksDisplay } from './clocks-display.js';
import { RoomDisplay } from './room-display.js';
import { RoomsDisplay } from './rooms-display.js';

const initializedBlocks = new WeakSet();

export const Loom73Display = {

    init() {
        this.copyUrl();
        this.initNotice();
        this.initGallery();
        this.initWeather();
        this.initClocks();
        this.initRoom();
        this.initRooms();
    },

    copyUrl() {
        document.querySelectorAll('[data-copy-url]').forEach(block => {
            if (initializedBlocks.has(block)) return;

            const input = block.querySelector('[data-copy-url-input]');
            const button = block.querySelector('[data-copy-url-button]');
            const message = block.querySelector('[data-copy-url-message]');

            if (!input || !button || !message) return;

            initializedBlocks.add(block);
            button.hidden = false;

            button.addEventListener('click', async () => {
                button.disabled = true;
                message.textContent = '';

                try {
                    if (!navigator.clipboard?.writeText) {
                        throw new Error('Clipboard unavailable');
                    }

                    await navigator.clipboard.writeText(input.value);
                    message.textContent = 'Indirizzo copiato.';
                } catch {
                    input.focus();
                    input.select();

                    message.textContent =
                        'Copia automatica non disponibile. '
                        + 'L’indirizzo è selezionato: usa Ctrl+C o ⌘C.';
                } finally {
                    button.disabled = false;
                }
            });
        });
    },

    watch({
              url,
              interval = 60_000,
              revision = null,
              onUpdate,
          }) {
        let currentRevision = revision;
        let timer = null;
        let stopped = false;
        let request = null;

        const refresh = async () => {

            if (stopped) return;

            request = new AbortController();

            const timeout = setTimeout(() => {
                request?.abort();
            }, 15_000);

            try {
                const response = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: request.signal,
                });

                if (!response.ok || response.redirected) {
                    throw new Error('Aggiornamento del display non riuscito.');
                }

                const snapshot = await response.json();

                if (
                    typeof snapshot.revision !== 'string'
                    || !Object.hasOwn(snapshot, 'data')
                ) {
                    throw new Error('Risposta del display non valida.');
                }

                if (
                    !stopped
                    && snapshot.revision !== currentRevision
                ) {
                    await onUpdate(snapshot.data);
                    currentRevision = snapshot.revision;
                }
            } catch (error) {
                if (!stopped) {
                    console.warn('[Loom73Display]', error);
                }
            } finally {
                clearTimeout(timeout);
                request = null;

                if (!stopped) {
                    timer = setTimeout(refresh, interval);
                }
            }
        };

        refresh();

        return () => {
            stopped = true;
            clearTimeout(timer);
            request?.abort();
        };
    },

    initNotice() {
        document.querySelectorAll('[data-display-component="notice"]')
            .forEach(component => {
                if (component.dataset.displayReady === '1') return;

                const title = component.querySelector('[data-notice-title]');
                const content = component.querySelector('[data-notice-content]');
                const url = component.dataset.displayUrl;

                if (!title || !content || !url) return;

                component.dataset.displayReady = '1';

                this.watch({
                    url,
                    interval: 60_000,
                    revision: component.dataset.displayRevision,
                    onUpdate: data => {
                        if (
                            !data
                            || typeof data.title_html !== 'string'
                            || typeof data.content_html !== 'string'
                        ) {
                            throw new Error('Dati dell’avviso non validi.');
                        }

                        title.innerHTML = data.title_html;
                        content.innerHTML = data.content_html;
                    },
                });
            });
    },

    initGallery() {
        document.querySelectorAll('[data-display-component="gallery"]')
            .forEach(component => {
                if (component.dataset.displayReady === '1') return;

                const url = component.dataset.displayUrl;

                if (!url) return;

                try {
                    const player = new GalleryPlayer(component);

                    component.dataset.displayReady = '1';

                    void player.start();

                    this.watch({
                        url,
                        interval: 60_000,
                        revision: component.dataset.displayRevision,
                        onUpdate: data => player.update(data),
                    });
                } catch (error) {
                    console.warn(
                        '[Loom73Display] Avvio gallery non riuscito',
                        error
                    );
                }
            });
    },

    initWeather() {
        const root = document.querySelector(
            '[data-display-component="weather"]'
        );

        if (!root || root.dataset.displayReady === 'true') {
            return;
        }



        const url = root.dataset.displayUrl;

        if (!url) {
            return;
        }

        try {
            const weather = new WeatherDisplay(root);

            weather.start();
            root.dataset.displayReady = 'true';

            this.watch({
                url,
                interval: 60000,
                revision: root.dataset.displayRevision,
                onUpdate: data => weather.update(data),
            });
        } catch (error) {
            console.warn(
                '[Loom73Display] Inizializzazione meteo non riuscita.',
                error
            );
        }
    },

    initClocks() {
        const root = document.querySelector(
            '[data-display-component="clocks"]'
        );

        if (!root || root.dataset.displayReady === 'true') {
            return;
        }

        const url = root.dataset.displayUrl;

        if (!url) {
            return;
        }

        try {
            const clocks = new ClocksDisplay(root);

            clocks.start();
            root.dataset.displayReady = 'true';

            this.watch({
                url,
                interval: 60000,
                revision: root.dataset.displayRevision,
                onUpdate: data => clocks.update(data),
            });
        } catch (error) {
            console.warn(
                '[Loom73Display] Inizializzazione degli orologi non riuscita.',
                error
            );
        }
    },

    initRoom() {
        const root = document.querySelector(
            '[data-display-component="room"]'
        );

        if (!root || root.dataset.displayReady === 'true') {
            return;
        }

        const url = root.dataset.displayUrl;

        if (!url) {
            return;
        }

        try {
            const room = new RoomDisplay(root);

            root.dataset.displayReady = 'true';

            this.watch({
                url,
                interval: 60000,
                revision: root.dataset.displayRevision,
                onUpdate: data => room.update(data),
            });
        } catch (error) {
            console.warn(
                '[Loom73Display] Inizializzazione della sala non riuscita.',
                error
            );
        }
    },

    initRooms() {
        const root = document.querySelector(
            '[data-display-component="rooms"]'
        );

        if (!root || root.dataset.displayReady === 'true') {
            return;
        }

        const url = root.dataset.displayUrl;

        if (!url) {
            return;
        }

        try {
            const rooms = new RoomsDisplay(root);

            root.dataset.displayReady = 'true';

            this.watch({
                url,
                interval: 60000,
                revision: root.dataset.displayRevision,
                onUpdate: data => rooms.update(data),
            });
        } catch (error) {
            console.warn(
                '[Loom73Display] Inizializzazione delle sale non riuscita.',
                error
            );
        }
    },
};