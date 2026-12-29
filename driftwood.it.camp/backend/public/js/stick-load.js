(() => {
    const queue = [];
    let mode = 'list';
    let running = false;
    let deckToken = 0;

    const finishWhenReady = (image, resolve, timeoutMs) => {
        let done = false;
        const finish = () => {
            if (done) {
                return;
            }
            done = true;
            resolve();
        };
        if (!image) {
            finish();
            return;
        }
        if (image.complete && (image.naturalWidth > 0 || !image.getAttribute('src'))) {
            finish();
            return;
        }
        image.addEventListener('load', finish, { once: true });
        image.addEventListener('error', finish, { once: true });
        if (image.complete && image.naturalWidth > 0) {
            finish();
        }
        window.setTimeout(finish, timeoutMs);
    };

    const waitFor = (image, timeoutMs = 8000) => new Promise((resolve) => finishWhenReady(image, resolve, timeoutMs));

    const showIfReady = (frame, image) => {
        if (image.complete && image.naturalWidth > 0) {
            frame.classList.add('is-ready');
            return true;
        }
        return false;
    };

    const markReady = (frame) => {
        const image = frame.querySelector('img');
        if (!image || frame.dataset.watch === '1') {
            if (image) {
                showIfReady(frame, image);
            }
            return;
        }
        frame.dataset.watch = '1';
        const ready = () => showIfReady(frame, image);
        if (ready()) {
            return;
        }
        image.addEventListener('load', ready);
        const poll = window.setInterval(() => {
            if (ready() || frame.classList.contains('is-ready')) {
                window.clearInterval(poll);
            }
        }, 120);
        window.setTimeout(() => window.clearInterval(poll), 12000);
    };

    const imageOf = (card) => card?.querySelector('.stick-frame img') || null;

    const start = (image) => {
        if (!image) {
            return Promise.resolve();
        }
        const frame = image.closest('.stick-frame');
        if (frame) {
            markReady(frame);
        }
        if (image.dataset.src && !image.getAttribute('src')) {
            image.src = image.dataset.src;
        }
        if (frame) {
            showIfReady(frame, image);
        }
        return waitFor(image).then(() => {
            if (frame) {
                showIfReady(frame, image);
            }
        });
    };

    const enqueue = (root = document) => {
        root.querySelectorAll('.stick-frame').forEach((frame) => {
            const image = frame.querySelector('img');
            if (!image || frame.dataset.queued === '1') {
                return;
            }
            frame.dataset.queued = '1';
            markReady(frame);
            if (image.dataset.src || image.getAttribute('src')) {
                queue.push(image);
            }
        });
        if (mode === 'list') {
            loadWalker();
            run();
        }
    };

    const loadWalker = () => {
        const walker = document.querySelector('.foot img');
        if (walker && walker.dataset.src && !walker.getAttribute('src')) {
            walker.src = walker.dataset.src;
        }
    };

    const run = async () => {
        if (running) {
            return;
        }
        running = true;
        const pending = queue.splice(0, queue.length);
        await Promise.all(pending.map((image) => start(image)));
        running = false;
        if (mode === 'list' && queue.length) {
            run();
        }
    };

    const setDeck = (cards, index) => {
        mode = 'deck';
        const token = ++deckToken;
        const current = imageOf(cards[index]);
        const next = imageOf(cards[index + 1]);
        [current, next].forEach((image) => {
            const frame = image?.closest('.stick-frame');
            if (frame) {
                markReady(frame);
            }
        });
        (async () => {
            if (token !== deckToken) {
                return;
            }
            await Promise.all([start(current), start(next)]);
        })();
    };

    const setList = () => {
        mode = 'list';
        deckToken += 1;
        document.querySelectorAll('.grid .stick-frame').forEach((frame) => {
            const image = frame.querySelector('img');
            if (!image) {
                return;
            }
            markReady(frame);
            if (image.dataset.src && !image.getAttribute('src') && !queue.includes(image)) {
                queue.push(image);
            }
        });
        run();
    };

    window.StickLoad = { enqueue, setDeck, setList };
    enqueue();
    window.addEventListener('catalog:updated', (event) => {
        enqueue(event.detail || document);
    });
})();
