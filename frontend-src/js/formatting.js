/**
 * Loom73Formatting
 * Basic textarea formatting: *bold* and _italic_.
 *
 * Markup:
 *   <textarea data-formatting="basic"></textarea>
 */

const initializedFields = new WeakSet();

export const Loom73Formatting = {
    init(options = {}) {
        const root = options.root || document;
        const labels = {
            group: 'Text Formatting',
            bold: 'Bold',
            italic: 'Italic',
            ...(options.labels || {}),
        };

        root.querySelectorAll('textarea[data-formatting="basic"]')
            .forEach(field => {
                this.initField(field, labels);
            });
    },

    initField(field, labels) {
        if (initializedFields.has(field)) return;

        initializedFields.add(field);

        const toolbar = document.createElement('div');
        toolbar.className = 'formatting-toolbar';
        toolbar.setAttribute('role', 'group');
        toolbar.setAttribute('aria-label', labels.group);

        const formats = [
            { marker: '*', label: labels.bold, tag: 'strong', text: 'B' },
            { marker: '_', label: labels.italic, tag: 'em', text: 'I' },
        ];

        formats.forEach(({ marker, label, tag, text }) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.title = label;
            button.disabled = field.disabled || field.readOnly;
            button.setAttribute('aria-label', label);

            const icon = document.createElement(tag);
            icon.textContent = text;
            button.append(icon);

            button.addEventListener('click', () => {
                this.toggleFormatting(field, marker);
            });

            toolbar.append(button);
        });

        field.before(toolbar);
    },

    toggleFormatting(field, marker) {
        if (field.disabled || field.readOnly) return;

        const start = field.selectionStart;
        const end = field.selectionEnd;
        const value = field.value;
        const selected = value.slice(start, end);

        const wrapped = start > 0
            && value[start - 1] === marker
            && value[end] === marker;

        if (wrapped) {
            field.setRangeText(selected, start - 1, end + 1, 'select');
        } else {
            field.setRangeText(
                marker + selected + marker,
                start,
                end,
                'end'
            );

            field.setSelectionRange(start + 1, end + 1);
        }

        field.focus();
        field.dispatchEvent(new Event('input', { bubbles: true }));
    },
};