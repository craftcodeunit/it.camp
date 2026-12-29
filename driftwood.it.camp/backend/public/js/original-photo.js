(() => {
    const box = document.querySelector('[data-photo-switch]');
    const zoom = document.querySelector('[data-zoom]');
    if (!box || !zoom) {
        return;
    }

    const image = zoom.querySelector('.stick-frame img');
    const frame = zoom.querySelector('.stick-frame');
    const note = box.querySelector('.photo-switch-note');
    const buttons = [...box.querySelectorAll('[data-photo]')];
    if (!image || !frame || !note || !buttons.length) {
        return;
    }

    const sources = {
        catalog: box.dataset.catalog,
        original: box.dataset.original,
    };
    const notes = {
        catalog: 'Оригинал показывает, как палка выглядит в реальности. Нажмите на превью — фото откроется здесь же.',
        original: 'Сейчас открыт оригинал: так палка выглядит в реальности. Нажмите «В каталоге», чтобы вернуть прежнее фото.',
    };

    const show = (kind) => {
        const src = sources[kind];
        if (!src || image.getAttribute('src') === src) {
            buttons.forEach((button) => {
                const on = button.dataset.photo === kind;
                button.classList.toggle('is-on', on);
                button.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            note.textContent = notes[kind];
            return;
        }

        frame.classList.remove('is-ready');
        image.alt = kind === 'original'
            ? `${image.alt.replace(/, оригинал$/, '')}, оригинал`
            : image.alt.replace(/, оригинал$/, '');
        image.src = src;
        buttons.forEach((button) => {
            const on = button.dataset.photo === kind;
            button.classList.toggle('is-on', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        note.textContent = notes[kind];
    };

    buttons.forEach((button) => {
        button.addEventListener('click', () => show(button.dataset.photo));
    });
})();
