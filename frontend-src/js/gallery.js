export const Loom73Gallery = {
    init() {
        document.querySelectorAll('[data-gallery-visibility]')
            .forEach((form) => {
                const input = form.querySelector(
                    'input[type="checkbox"][name="is_visible"]'
                );
                const button = form.querySelector('button[type="submit"]');
                const message = form.querySelector('[data-visibility-message]');
                const image = form.closest('tr')
                    ?.querySelector('.gallery-thumbnail');

                if (!input || !message || form.dataset.visibilityReady) {
                    return;
                }

                form.dataset.visibilityReady = '1';

                let savedValue = input.checked;

                if (button) {
                    button.hidden = true;
                }

                const save = async (event) => {
                    event.preventDefault();

                    if (input.disabled) {
                        return;
                    }

                    const body = new FormData(form);
                    body.set('is_visible', input.checked ? '1' : '0');

                    input.disabled = true;
                    form.setAttribute('aria-busy', 'true');
                    message.textContent = 'Salvataggio…';

                    try {
                        const response = await fetch(form.action, {
                            method: 'POST',
                            body,
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                            },
                        });

                        const contentType = response.headers
                            .get('content-type') || '';

                        if (
                            response.redirected
                            || !contentType.includes('application/json')
                        ) {
                            throw new Error(
                                'Sessione o risposta non valida. Ricarica la pagina.'
                            );
                        }

                        const result = await response.json();

                        if (!response.ok || result.success !== true) {
                            throw new Error(
                                result.message || 'Salvataggio non riuscito.'
                            );
                        }

                        if (typeof result.is_visible !== 'boolean') {
                            throw new Error(
                                'Risposta non valida. Ricarica la pagina.'
                            );
                        }

                        savedValue = result.is_visible;
                        input.checked = savedValue;

                        image?.classList.toggle('is_visible', savedValue);
                        message.textContent = result.message;
                    } catch (error) {
                        input.checked = savedValue;

                        message.textContent = error instanceof Error
                            ? error.message
                            : 'Impossibile confermare il salvataggio. Ricarica la pagina.';
                    } finally {
                        input.disabled = false;
                        form.removeAttribute('aria-busy');
                    }
                };

                input.addEventListener('change', save);
                form.addEventListener('submit', save);
            });
    },
};