export class GalleryPlayer {
    constructor(root) {
        this.root = root;
        this.cards = [...root.querySelectorAll('[data-gallery-card]')];
        this.progress = root.querySelector('[data-gallery-progress]');
        this.fill = root.querySelector('[data-gallery-progress-fill]');

        const snapshot = JSON.parse(
            root.querySelector('[data-gallery-initial]').textContent
        );

        if (!['portrait', 'landscape'].includes(snapshot.data.layout)) {
            throw new Error('Formato della gallery non valido.');
        }

        this.layout = snapshot.data.layout;
        this.root.dataset.layout = this.layout;

        this.duration = snapshot.data.slide_duration_seconds * 1000;
        this.currentIndex = 0;
        this.running = false;
        this.animations = new Set();

        this.stage = root.querySelector('[data-gallery-stage]');
        this.pending = null;
        this.ready = false;
    }

    async start() {
        if (this.running) return;

        this.running = true;

        try {
            // Aspettiamo il caricamento prima di avviare il conteggio.
            const results = await Promise.allSettled(
                this.cards.map(card => this.loadImage(card))
            );

            if (!this.running) return;

            this.cards = this.cards.filter((card, index) => {
                if (results[index].status === 'fulfilled') return true;

                console.warn(
                    '[GalleryPlayer] Immagine non disponibile',
                    card.dataset.slideId,
                    results[index].reason
                );

                card.remove();
                return false;
            });

            this.currentIndex = Math.min(
                this.currentIndex,
                Math.max(0, this.cards.length - 1)
            );

            this.ready = true;
            this.applyPending();
            this.arrange();

            while (this.running && this.cards.length > 1) {
                await this.hold();

                if (!this.running) break;

                const change = this.applyPending();

                if (this.cards.length < 2) break;

                if (change && (!change.keptCurrent || change.layoutChanged)) {
                    // La vecchia carta è stata rimossa:
                    // diamo alla nuova prima carta un intero tempo di lettura.
                    continue;
                }

                await this.advance();
            }

            this.running = false;
        } catch (error) {
            if (this.running) {
                console.warn('[GalleryPlayer]', error);
            }

            this.stop();
            this.arrange();
        }
    }

    loadImage(card) {
        const image = card.querySelector('img');

        return new Promise((resolve, reject) => {
            let timeout;

            const cleanup = () => {
                clearTimeout(timeout);
                image.removeEventListener('load', loaded);
                image.removeEventListener('error', failed);
            };

            const loaded = () => {
                cleanup();

                if (image.naturalWidth > 0) {
                    resolve();
                } else {
                    reject(new Error('Immagine priva di dimensioni valide.'));
                }
            };

            const failed = () => {
                cleanup();
                reject(new Error('Caricamento immagine non riuscito.'));
            };

            if (image.complete) {
                loaded();
                return;
            }

            image.addEventListener('load', loaded);
            image.addEventListener('error', failed);

            timeout = setTimeout(failed, 15_000);
        });
    }

    arrange() {
        const count = this.cards.length;

        this.root.classList.toggle('gallery-player--deck', count > 1);
        this.progress.hidden = count < 2;

        if (count === 0) return;

        const nextIndex = (this.currentIndex + 1) % count;

        this.cards.forEach((card, index) => {
            card.style.removeProperty('z-index');

            if (index === this.currentIndex) {
                card.dataset.state = 'front';
            } else if (index === nextIndex) {
                card.dataset.state = 'back';
            } else {
                card.dataset.state = 'hidden';
            }
        });
    }

    async hold() {
        const animation = this.play(
            this.fill,
            [
                { transform: 'scaleX(0)' },
                { transform: 'scaleX(1)' },
            ],
            this.duration,
            'linear'
        );

        try {
            await animation.finished;
        } finally {
            this.release(animation);
        }
    }

    async advance() {
        const count = this.cards.length;
        const nextIndex = (this.currentIndex + 1) % count;
        const outgoing = this.cards[this.currentIndex];
        const incoming = this.cards[nextIndex];

        const styles = getComputedStyle(this.root);

        const departDuration = this.readTime(
            styles,
            '--deck-depart-duration'
        );

        const returnDuration = this.readTime(
            styles,
            '--deck-return-duration'
        );

        const revealDuration = this.readTime(
            styles,
            '--deck-reveal-duration'
        );

        const returnFadeDuration = this.readTime(
            styles,
            '--deck-return-fade-duration'
        );

        const easing = styles.getPropertyValue('--deck-easing').trim();

        const front = this.pose(styles, 'front');
        const back = this.pose(styles, 'back');
        const exit = this.pose(styles, 'exit');

        const opacity = name => Number.parseFloat(
            styles.getPropertyValue(`--deck-${name}-opacity`)
        );

        const active = [];

        try {
            outgoing.style.zIndex = '3';
            incoming.style.zIndex = '2';

            const entering = this.play(
                incoming,
                [
                    { transform: back, opacity: opacity('back') },
                    { transform: front, opacity: opacity('front') },
                ],
                departDuration + returnDuration,
                easing
            );

            const departing = this.play(
                outgoing,
                [
                    { transform: front, opacity: opacity('front') },
                    { transform: exit, opacity: 0 },
                ],
                departDuration,
                easing
            );

            active.push(entering, departing);

            await departing.finished;

            if (!this.running) return;

            outgoing.style.zIndex = '0';

            let revealing = null;

            if (count > 2) {
                const following = this.cards[(nextIndex + 1) % count];

                following.dataset.state = 'back';
                following.style.zIndex = '1';

                revealing = this.play(
                    following,
                    [
                        { opacity: 0 },
                        { opacity: opacity('back') },
                    ],
                    revealDuration,
                    easing
                );

                active.push(revealing);
            }

            // Rientro completamente invisibile.
            const returning = this.play(
                outgoing,
                [
                    { transform: exit, opacity: 0 },
                    { transform: back, opacity: 0 },
                ],
                returnDuration,
                easing
            );

            active.push(returning);
            this.release(departing);

            await Promise.all([
                entering.finished,
                returning.finished,
                ...(revealing ? [revealing.finished] : []),
            ]);

            if (!this.running) return;

            if (count === 2) {
                // Ora la carta è arrivata: può ricomparire.
                const returningReveal = this.play(
                    outgoing,
                    [
                        { transform: back, opacity: 0 },
                        { transform: back, opacity: opacity('back') },
                    ],
                    returnFadeDuration,
                    easing
                );

                active.push(returningReveal);

                // La nuova animazione mantiene posa e opacità
                // mentre rimuoviamo quella precedente.
                this.release(returning);

                await returningReveal.finished;

                if (!this.running) return;
            }

            this.currentIndex = nextIndex;

            // Applichiamo gli stati definitivi prima di cancellare
            // gli effetti delle animazioni, evitando il flash.
            this.arrange();
        } finally {
            active.forEach(animation => this.release(animation));
        }
    }

    pose(styles, name) {
        const value = property => styles
            .getPropertyValue(`--deck-${name}-${property}`)
            .trim();

        return [
            'translate(-50%, -50%)',
            `translate(${value('x')}, ${value('y')})`,
            `rotate(${value('angle')})`,
            `scale(${value('scale')})`,
        ].join(' ');
    }

    readTime(styles, property) {
        const value = styles.getPropertyValue(property).trim();
        const amount = Number.parseFloat(value);

        if (!Number.isFinite(amount) || amount < 0) {
            throw new Error(`Tempo CSS non valido: ${property}`);
        }

        return value.endsWith('ms') ? amount : amount * 1000;
    }

    play(element, frames, duration, easing) {
        const animation = element.animate(frames, {
            duration,
            easing,
            fill: 'forwards',
        });

        this.animations.add(animation);

        return animation;
    }

    release(animation) {
        animation.cancel();
        this.animations.delete(animation);
    }

    stop() {
        this.running = false;

        this.animations.forEach(animation => animation.cancel());
        this.animations.clear();
    }


    async update(data) {
        if (
            !data
            || !Number.isSafeInteger(data.slide_duration_seconds)
            || data.slide_duration_seconds <= 0
            || !['portrait', 'landscape'].includes(data.layout)
            || !Array.isArray(data.slides)
        ) {
            throw new Error('Snapshot della gallery non valido.');
        }

        const ids = new Set();

        const existing = new Map(
            this.cards.map(card => [card.dataset.slideId, card])
        );

        const cards = data.slides.map(slide => {
            if (
                typeof slide.id !== 'string'
                || slide.id === ''
                || ids.has(slide.id)
                || typeof slide.url !== 'string'
                || slide.url === ''
            ) {
                throw new Error('Slide della gallery non valida.');
            }

            ids.add(slide.id);

            const current = existing.get(slide.id);

            // Riutilizziamo le carte già presenti con la stessa immagine.
            if (
                current?.querySelector('img').getAttribute('src')
                === slide.url
            ) {
                return current;
            }

            const card = document.createElement('div');
            card.className = 'gallery-card';
            card.dataset.galleryCard = '';
            card.dataset.slideId = slide.id;
            card.dataset.state = 'hidden';

            const image = document.createElement('img');
            image.alt = '';
            image.draggable = false;
            image.src = slide.url;

            card.append(image);

            return card;
        });

        // Se una nuova immagine fallisce, il mazzo attuale resta invariato.
        await Promise.all(
            cards.map(card => this.loadImage(card))
        );

        this.pending = {
            cards,
            duration: data.slide_duration_seconds * 1000,
            layout: data.layout,
        };

        // Una gallery statica o vuota non ha un ciclo da attendere.
        if (this.ready && !this.running) {
            this.applyPending();

            if (this.cards.length > 1) {
                void this.start();
            }
        }
    }

    applyPending() {
        if (this.pending === null) return null;

        const currentId = this.cards[this.currentIndex]?.dataset.slideId;
        const pending = this.pending;

        const index = pending.cards.findIndex(
            card => card.dataset.slideId === currentId
        );

        const layoutChanged = pending.layout !== this.layout;

        this.stage.replaceChildren(...pending.cards);

        this.cards = pending.cards;
        this.duration = pending.duration;
        this.layout = pending.layout;
        this.root.dataset.layout = this.layout;

        this.currentIndex = index >= 0 ? index : 0;
        this.pending = null;

        this.arrange();

        return {
            keptCurrent: index >= 0,
            layoutChanged,
        };
    }

}