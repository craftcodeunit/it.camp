(() => {
    const grid = document.querySelector('.grid');
    const sentinel = document.querySelector('.more-sentinel');
    if (!grid) {
        return;
    }

    let offset = Number(grid.dataset.offset || 0);
    const total = Number(grid.dataset.total || 0);
    let loading = false;
    let pending = null;

    const columns = () => {
        const tracks = getComputedStyle(grid).gridTemplateColumns.split(' ').filter(Boolean);
        return Math.max(1, tracks.length);
    };

    const batchSize = () => {
        if (document.body.classList.contains('deck-mode')) {
            return 2;
        }
        if (window.matchMedia('(max-width: 860px)').matches) {
            return 5;
        }
        return columns() * 5;
    };

    const loadMore = async (limit = batchSize()) => {
        if (offset >= total) {
            return;
        }
        if (loading) {
            return pending;
        }
        loading = true;
        pending = (async () => {
            const params = new URLSearchParams({
                offset: String(offset),
                limit: String(limit),
                sort: grid.dataset.sort || 'default',
            });
            if (grid.dataset.category) {
                params.set('category', grid.dataset.category);
            }
            if (grid.dataset.min) {
                params.set('min', grid.dataset.min);
            }
            if (grid.dataset.max) {
                params.set('max', grid.dataset.max);
            }

            const response = await fetch(`/catalog/feed?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) {
                return;
            }

            const html = await response.text();
            const wrap = document.createElement('div');
            wrap.innerHTML = html;
            const cards = [...wrap.querySelectorAll('article')];
            if (!cards.length) {
                offset = total;
            }
            cards.forEach((card) => grid.appendChild(card));
            offset += cards.length;
            grid.dataset.offset = String(offset);
            window.dispatchEvent(new CustomEvent('catalog:updated', { detail: grid }));
            if (offset >= total && sentinel) {
                sentinel.remove();
            }
        })();

        try {
            await pending;
        } finally {
            loading = false;
            pending = null;
        }
        maybeFill();
    };

    const maybeFill = () => {
        if (!sentinel || !sentinel.isConnected || document.body.classList.contains('deck-mode')) {
            return;
        }
        const rect = sentinel.getBoundingClientRect();
        if (rect.top < window.innerHeight + 80) {
            loadMore();
        }
    };

    if (sentinel) {
        const observer = new IntersectionObserver((entries) => {
            if (document.body.classList.contains('deck-mode')) {
                return;
            }
            if (entries.some((entry) => entry.isIntersecting)) {
                loadMore();
            }
        }, { rootMargin: '80px 0px' });
        observer.observe(sentinel);
    }

    window.CatalogMore = {
        loadMore,
        remaining: () => total - offset,
        loaded: () => offset,
    };
})();
