document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.action.includes('/cart/add/')) {
        return;
    }

    event.preventDefault();

    const article = form.closest('article, .product');
    const image = article ? article.querySelector('img') : null;
    const cart = document.querySelector('.cart-link');

    const response = await fetch(form.action, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (!response.ok) {
        form.submit();
        return;
    }

    const data = await response.json();
    flyToCart(image, cart);
    window.setTimeout(() => updateCart(data.count), 520);
});

function flyToCart(image, cart) {
    if (!image || !cart) {
        return;
    }

    const from = image.getBoundingClientRect();
    const to = cart.getBoundingClientRect();
    const ghost = image.cloneNode();
    ghost.className = 'fly-stick';
    ghost.style.left = `${from.left}px`;
    ghost.style.top = `${from.top}px`;
    ghost.style.width = `${from.width}px`;
    ghost.style.height = `${from.height}px`;
    document.body.appendChild(ghost);

    requestAnimationFrame(() => {
        ghost.style.left = `${to.left + to.width / 2 - 18}px`;
        ghost.style.top = `${to.top + to.height / 2 - 10}px`;
        ghost.style.width = '36px';
        ghost.style.height = '20px';
        ghost.style.opacity = '0.15';
    });

    window.setTimeout(() => ghost.remove(), 560);
}

function updateCart(count) {
    const link = document.querySelector('.cart-link');
    if (!link) {
        return;
    }

    link.classList.toggle('is-full', count > 0);
    const icon = link.querySelector('.cart-icon');
    if (count > 0 && icon && !icon.querySelector('.cart-item')) {
        icon.insertAdjacentHTML('beforeend', '<path class="cart-item" d="M12.2 13.2 10.4 6.8M16 13V5.6M19.8 13.2l1.8-6.2"></path>');
    }
    const label = link.querySelector('.cart-label');
    if (label) {
        label.innerHTML = count
            ? `Корзина · <span class="cart-count">${count}</span>`
            : 'Корзина';
    }
    link.classList.add('cart-bump');
    window.setTimeout(() => link.classList.remove('cart-bump'), 280);
}
