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

        this.update(initial.data);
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
        }

        // Aggiorniamo la pagina solo dopo aver preparato tutte le sale.
        this.list.replaceChildren(fragment);

        this.empty.hidden = data.rooms.length > 0;
        this.root.dataset.roomCount = String(data.rooms.length);
    }
}