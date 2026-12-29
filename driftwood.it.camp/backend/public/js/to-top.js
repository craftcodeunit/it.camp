(() => {
    const button = document.querySelector('.to-top');
    if (!button) {
        return;
    }

    const threshold = 200;

    const update = () => {
        const show = window.scrollY > threshold && !document.body.classList.contains('deck-mode');
        button.hidden = !show;
    };

    button.addEventListener('click', () => {
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    });

    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    new MutationObserver(update).observe(document.body, {
        attributes: true,
        attributeFilter: ['class'],
    });
    update();
})();
