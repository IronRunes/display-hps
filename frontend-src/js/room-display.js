export class RoomDisplay {
    constructor(root, data= null) {
        this.root = root;

        this.name = root.querySelector('[data-room-name]');
        this.title = root.querySelector('[data-room-title]');
        this.description = root.querySelector('[data-room-description]');

        this.schedule = root.querySelector('[data-room-schedule]');
        this.date = root.querySelector('[data-room-date]');
        this.times = root.querySelector('[data-room-times]');
        this.start = root.querySelector('[data-room-start]');
        this.end = root.querySelector('[data-room-end]');
        this.separator = root.querySelector('[data-room-time-separator]');

        this.dateFormatter = new Intl.DateTimeFormat('it-IT', {
            timeZone: 'UTC',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        });

        if (data === null) {
            const initial = JSON.parse(
                root.querySelector('[data-room-initial]').textContent
            );

            data = initial.data;
        }

        this.update(data);
    }

    update(data) {
        const room = data?.room;

        if (
            !room
            || typeof room.name !== 'string'
            || typeof room.event_title_html !== 'string'
            || typeof room.event_description_html !== 'string'
        ) {
            throw new Error('Snapshot della sala non valido.');
        }

        // Prepariamo i valori prima di modificare il DOM.
        const date = this.formatDate(room.event_date);
        const start = this.formatTime(room.event_start_time);
        const end = this.formatTime(room.event_end_time);

        this.name.textContent = room.name;

        // HTML già elaborato da Brocade\Formatting.
        this.title.innerHTML = room.event_title_html;
        this.description.innerHTML = room.event_description_html;

        this.title.hidden = this.title.textContent.trim() === '';
        this.description.hidden = this.description.textContent.trim() === '';

        this.setTime(this.date, date);
        this.setTime(this.start, start);
        this.setTime(this.end, end);

        this.separator.hidden = start === null || end === null;
        this.times.hidden = start === null && end === null;
        this.schedule.hidden = date === null
            && start === null
            && end === null;
    }

    formatDate(value) {
        if (value === null || value === '') {
            return null;
        }

        if (
            typeof value !== 'string'
            || !/^\d{4}-\d{2}-\d{2}$/.test(value)
        ) {
            throw new Error('Data dell’evento non valida.');
        }

        const date = new Date(`${value}T00:00:00Z`);

        if (
            !Number.isFinite(date.getTime())
            || date.toISOString().slice(0, 10) !== value
        ) {
            throw new Error('Data dell’evento non valida.');
        }

        return {
            value,
            label: this.dateFormatter.format(date),
        };
    }

    formatTime(value) {
        if (value === null || value === '') {
            return null;
        }

        if (
            typeof value !== 'string'
            || !/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/.test(value)
        ) {
            throw new Error('Orario dell’evento non valido.');
        }

        return {
            value,
            label: value.slice(0, 5),
        };
    }

    setTime(element, formatted) {
        element.hidden = formatted === null;
        element.textContent = formatted?.label ?? '';

        if (formatted === null) {
            element.removeAttribute('datetime');
        } else {
            element.dateTime = formatted.value;
        }
    }
}