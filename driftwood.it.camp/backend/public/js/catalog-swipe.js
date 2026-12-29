(() => {
    const play = document.querySelector('.play-cards');
    const exit = document.querySelector('.deck-exit');
    const bar = document.querySelector('.deck-bar');
    const count = document.querySelector('.deck-count');
    const grid = document.querySelector('.grid');
    if (!play || !exit || !bar || !count || !grid) {
        return;
    }

    let cards = [...grid.querySelectorAll('article')];
    if (!cards.length) {
        return;
    }

    const total = Number(grid.dataset.total || cards.length);

    window.addEventListener('catalog:updated', () => {
        cards = [...grid.querySelectorAll('article')];
        if (active) {
            render();
            warmDeck();
        }
    });

    const mobile = window.matchMedia('(max-width: 860px)');
    const swipeLimit = 78;
    let index = 0;
    let active = false;
    let drag = null;
    let suppressClick = false;

    play.addEventListener('click', () => {
        if (mobile.matches) {
            enter();
        }
    });
    exit.addEventListener('click', leave);
    mobile.addEventListener('change', () => {
        if (!mobile.matches) {
            leave();
        }
    });

    grid.addEventListener('pointerdown', onPointerDown);
    grid.addEventListener('pointermove', onPointerMove);
    grid.addEventListener('pointerup', onPointerUp);
    grid.addEventListener('pointercancel', onPointerUp);
    grid.addEventListener('click', onClick, true);

    function enter() {
        active = true;
        index = 0;
        document.body.classList.add('deck-mode');
        bar.hidden = false;
        play.hidden = true;
        render();
        warmDeck();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function leave() {
        if (!active) {
            return;
        }
        active = false;
        drag = null;
        document.body.classList.remove('deck-mode');
        bar.hidden = true;
        play.hidden = false;
        cards.forEach((card) => {
            card.classList.remove('is-front', 'is-next', 'is-prev', 'is-away', 'is-gone', 'is-dragging');
            card.style.transform = '';
            card.style.opacity = '';
            card.hidden = false;
        });
        window.StickLoad?.setList();
    }

    function render() {
        cards.forEach((card, i) => {
            const offset = i - index;
            card.classList.remove('is-front', 'is-next', 'is-prev', 'is-away', 'is-gone', 'is-dragging');
            card.style.transform = '';
            card.style.opacity = '';
            if (offset === 0) {
                card.classList.add('is-front');
                card.hidden = false;
            } else if (offset === 1) {
                card.classList.add('is-next');
                card.hidden = false;
            } else if (offset === -1) {
                card.classList.add('is-prev');
                card.hidden = false;
            } else {
                card.classList.add('is-away');
                card.hidden = true;
            }
        });
        count.textContent = `${index + 1} / ${total}`;
    }

    function warmDeck() {
        if (!active) {
            return;
        }
        window.StickLoad?.setDeck(cards, index);
        if (index >= cards.length - 2 && window.CatalogMore?.remaining() > 0) {
            window.CatalogMore.loadMore(2);
        }
    }

    function onPointerDown(event) {
        if (!active || event.button) {
            return;
        }
        if (event.target.closest('button, input, form')) {
            return;
        }
        const card = cards[index];
        drag = {
            id: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            dx: 0,
            locked: false,
        };
        card.setPointerCapture(event.pointerId);
        card.classList.add('is-dragging');
    }

    function onPointerMove(event) {
        if (!drag || event.pointerId !== drag.id) {
            return;
        }
        const dx = event.clientX - drag.startX;
        const dy = event.clientY - drag.startY;
        if (!drag.locked) {
            if (Math.abs(dx) < 8 && Math.abs(dy) < 8) {
                return;
            }
            if (Math.abs(dy) > Math.abs(dx)) {
                drag = null;
                cards[index].classList.remove('is-dragging');
                cards[index].style.transform = '';
                return;
            }
            drag.locked = true;
        }
        event.preventDefault();
        drag.dx = dx;
        const rotate = dx / 16;
        const lift = Math.min(18, Math.abs(dx) / 14);
        cards[index].style.transform = `translateX(${dx}px) translateY(${lift}px) rotate(${rotate}deg)`;
        cards[index].style.opacity = String(Math.max(0.45, 1 - Math.abs(dx) / 420));

        const next = cards[index + 1];
        if (next && dx < 0) {
            const progress = Math.min(1, Math.abs(dx) / 160);
            next.style.transform = `scale(${0.96 + progress * 0.04}) translateY(${12 - progress * 12}px)`;
            next.style.opacity = String(0.7 + progress * 0.3);
        }
    }

    function onPointerUp(event) {
        if (!drag || event.pointerId !== drag.id) {
            return;
        }
        const card = cards[index];
        const dx = drag.dx;
        card.classList.remove('is-dragging');
        drag = null;

        if (dx <= -swipeLimit && index < cards.length - 1) {
            fly(card, -1, () => {
                index += 1;
                render();
                warmDeck();
            });
            return;
        }
        if (dx <= -swipeLimit && window.CatalogMore && window.CatalogMore.remaining() > 0) {
            window.CatalogMore.loadMore(2).then(() => {
                cards = [...grid.querySelectorAll('article')];
                if (index < cards.length - 1) {
                    fly(card, -1, () => {
                        index += 1;
                        render();
                        warmDeck();
                    });
                } else {
                    card.style.transform = '';
                    card.style.opacity = '';
                    warmDeck();
                }
            });
            return;
        }
        if (dx >= swipeLimit && index > 0) {
            fly(card, 1, () => {
                index -= 1;
                render();
                warmDeck();
            });
            return;
        }
        card.style.transform = '';
        card.style.opacity = '';
        const next = cards[index + 1];
        if (next) {
            next.style.transform = '';
            next.style.opacity = '';
        }
        if (Math.abs(dx) > 8) {
            suppressClick = true;
        }
    }

    function onClick(event) {
        if (!suppressClick) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        suppressClick = false;
    }

    function fly(card, direction, done) {
        card.classList.add('is-gone');
        card.style.transform = `translateX(${direction * 130}%) translateY(28px) rotate(${direction * 22}deg)`;
        card.style.opacity = '0';
        window.setTimeout(done, 320);
    }
})();
