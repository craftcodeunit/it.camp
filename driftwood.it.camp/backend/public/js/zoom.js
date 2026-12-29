document.querySelectorAll('[data-zoom]').forEach((box) => {
    const img = box.querySelector('img');
    const lens = box.querySelector('.lens');
    const scale = 2.6;

    const hide = () => {
        lens.hidden = true;
    };

    const move = (event) => {
        const rect = img.getBoundingClientRect();
        const x = event.clientX - rect.left;
        const y = event.clientY - rect.top;
        if (x < 0 || y < 0 || x > rect.width || y > rect.height) {
            hide();
            return;
        }

        const size = lens.offsetWidth || 180;
        lens.hidden = false;
        lens.style.left = `${x - size / 2}px`;
        lens.style.top = `${y - size / 2}px`;
        lens.style.backgroundImage = `url("${img.currentSrc || img.src}")`;
        lens.style.backgroundRepeat = 'no-repeat';
        lens.style.backgroundSize = `${rect.width * scale}px ${rect.height * scale}px`;
        lens.style.backgroundPosition = `${-(x * scale - size / 2)}px ${-(y * scale - size / 2)}px`;
    };

    box.addEventListener('mouseenter', move);
    box.addEventListener('mousemove', move);
    box.addEventListener('mouseleave', hide);
});
