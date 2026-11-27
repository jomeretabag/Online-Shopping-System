(() => {
    const state = {
        csrf: '',
        categories: [],
        products: [],
        user: null,
        orders: [],
        cart: { items: [], subtotal: 0 },
        category: 'All',
        search: '',
        authMode: 'login',
        pendingCheckout: false,
        lastOrder: null,
        toastTimer: null
    };

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const money = amount => new Intl.NumberFormat('en-PH', {
        style: 'currency', currency: 'PHP', maximumFractionDigits: 2
    }).format(Number(amount) || 0);
    const escapeHTML = value => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[char]);
    const imageURL = value => {
        try {
            const url = new URL(String(value ?? ''));
            return url.protocol === 'https:' && url.hostname === 'images.pexels.com'
                ? escapeHTML(url.href)
                : '';
        } catch { return ''; }
    };
    const api = async (action, data = null, method = 'POST') => {
        const options = { method, headers: { Accept: 'application/json' } };
        let url = `api.php?action=${encodeURIComponent(action)}`;
        if (method === 'POST') {
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-Token'] = state.csrf;
            options.body = JSON.stringify({ ...data, action });
        } else if (data) {
            url += `&${new URLSearchParams(data)}`;
        }
        const response = await fetch(url, options);
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Unable to complete that request.');
        return result;
    };
    const notify = (message, isError = false) => {
        const toast = $('#toast');
        toast.textContent = message;
        toast.classList.toggle('error', isError);
        toast.classList.add('show');
        clearTimeout(state.toastTimer);
        state.toastTimer = setTimeout(() => toast.classList.remove('show'), 3300);
    };
    const showError = error => notify(error.message || 'Something went wrong. Please try again.', true);
    const cartCount = () => state.cart.items.reduce((sum, item) => sum + Number(item.quantity), 0);
    const currentProduct = id => state.products.find(product => Number(product.id) === Number(id));

    function setCart(cart) {
        state.cart = cart || { items: [], subtotal: 0 };
        $('#navCount').textContent = cartCount();
        renderCart();
        renderFeatured();
        renderCatalog();
    }

    function productCard(product) {
        const stock = Number(product.stock);
        const image = imageURL(product.image_url);
        return `<article class="product-card">
            <div class="product-art ${image ? '' : 'image-fallback'}" data-product="${Number(product.id)}" tabindex="0" role="button" aria-label="View ${escapeHTML(product.name)}">
                ${image ? `<img class="remote-image product-photo" src="${image}" alt="${escapeHTML(product.name)}" loading="lazy" decoding="async">` : ''}
                <span class="product-icon" aria-hidden="true">${escapeHTML(product.icon)}</span>
                <span class="product-category">${escapeHTML(product.category)}</span>
            </div>
            <div class="product-info">
                <div class="product-title-row"><h3 class="product-title" data-product="${Number(product.id)}">${escapeHTML(product.name)}</h3><span class="product-price">${money(product.price)}</span></div>
                <p class="product-description">${escapeHTML(product.description)}</p>
                <div class="product-meta"><span>Product #${Number(product.id)}</span><span><i class="stock-dot ${stock < 1 ? 'out' : ''}"></i>${stock ? `${stock} in stock` : 'Sold out'}</span></div>
                <div class="product-actions">
                    <button class="add-button" data-add="${Number(product.id)}" ${stock < 1 ? 'disabled' : ''}>${stock ? '＋ Add to cart' : 'Sold out'}</button>
                    <button class="detail-button" data-product="${Number(product.id)}">View details</button>
                </div>
            </div>
        </article>`;
    }

    function renderCategories() {
        $('#categoryGrid').innerHTML = state.categories.map(category => {
            const image = imageURL(category.image_url);
            return `
            <button class="category-card ${image ? '' : 'image-fallback'}" data-category="${escapeHTML(category.name)}">
                ${image ? `<img class="remote-image category-photo" src="${image}" alt="" loading="lazy" decoding="async">` : ''}
                <span class="category-icon" aria-hidden="true">${escapeHTML(category.icon)}</span>
                <span class="category-name">${escapeHTML(category.name)}</span><span class="category-arrow">↗</span>
            </button>`;
        }).join('');
    }

    function filteredProducts() {
        let products = [...state.products];
        if (state.category !== 'All') products = products.filter(product => product.category === state.category);
        const query = state.search.trim().toLowerCase();
        if (query) products = products.filter(product =>
            `${product.name} ${product.description} ${product.category}`.toLowerCase().includes(query)
        );
        const sort = $('#sortProducts')?.value || 'featured';
        if (sort === 'price-low') products.sort((a, b) => Number(a.price) - Number(b.price));
        if (sort === 'price-high') products.sort((a, b) => Number(b.price) - Number(a.price));
        if (sort === 'name') products.sort((a, b) => a.name.localeCompare(b.name));
        return products;
    }

    function renderFeatured() {
        const grid = $('#featuredGrid');
        if (!grid) return;
        const featured = state.products.filter(product => Number(product.featured)).slice(0, 4);
        grid.innerHTML = featured.length ? featured.map(productCard).join('') :
            '<p class="empty-state">Featured finds are coming soon.</p>';
        const arrivals = $('#newArrivalsGrid');
        if (arrivals) {
            const newest = [...state.products]
                .sort((first, second) => Number(second.id) - Number(first.id))
                .slice(0, 4);
            arrivals.innerHTML = newest.length ? newest.map(productCard).join('') :
                '<p class="empty-state">New arrivals are coming soon.</p>';
        }
    }

    function renderCatalog() {
        const grid = $('#productGrid');
        if (!grid) return;
        $('#filterChips').innerHTML = ['All', ...state.categories.map(category => category.name)].map(name => `
            <button class="filter-chip ${state.category === name ? 'selected' : ''}" data-filter="${escapeHTML(name)}">${escapeHTML(name)}</button>
        `).join('');
        const products = filteredProducts();
        grid.innerHTML = products.length ? products.map(productCard).join('') :
            '<div class="empty-state" style="grid-column:1/-1"><h2>No finds just yet</h2><p>Try a different search or category.</p></div>';
    }

    function renderProduct(id) {
        const product = currentProduct(id);
        if (!product) {
            $('#productDetail').innerHTML = '<div class="empty-state"><h2>We couldn’t find that product.</h2><a class="text-link" href="#products">Back to the collection ↗</a></div>';
            return;
        }
        const image = imageURL(product.image_url);
        $('#productDetail').innerHTML = `
            <div class="detail-art ${image ? '' : 'image-fallback'}">
                ${image ? `<img class="remote-image detail-photo" src="${image}" alt="${escapeHTML(product.name)}" decoding="async">` : ''}
                <span class="product-icon" aria-hidden="true">${escapeHTML(product.icon)}</span>
            </div>
            <div class="detail-copy">
                <p class="eyebrow">${escapeHTML(product.category)} · A SHOP EASE FIND</p>
                <h1>${escapeHTML(product.name)}</h1>
                <p class="product-id">Product #${Number(product.id)}</p>
                <p class="detail-description">${escapeHTML(product.description)}</p>
                <p class="detail-price">${money(product.price)}</p>
                <p class="detail-stock"><i class="stock-dot ${Number(product.stock) < 1 ? 'out' : ''}"></i>${Number(product.stock) ? `${Number(product.stock)} available` : 'Currently sold out'}</p>
                <label class="eyebrow" for="detailQuantity">QUANTITY</label>
                <div class="detail-actions"><div class="quantity-control"><button type="button" data-quantity="-1" aria-label="Decrease quantity">−</button><input id="detailQuantity" type="number" value="1" min="1" max="${Math.max(1, Number(product.stock))}" aria-label="Quantity"><button type="button" data-quantity="1" aria-label="Increase quantity">＋</button></div>
                    <button class="button button-primary" data-add="${Number(product.id)}" ${Number(product.stock) < 1 ? 'disabled' : ''}>Add to cart <span>↗</span></button></div>
                <p class="detail-fineprint">Secure checkout · Cash on Delivery · Stock is confirmed when your order is placed</p>
            </div>`;
    }

    function summaryMarkup(title, button, action, includeShipping = true) {
        const items = state.cart.items;
        return `<h2>${title}</h2><div class="summary-lines">
            ${items.map(item => `<div class="summary-product"><span>${escapeHTML(item.name)} <strong>× ${item.quantity}</strong></span><span>${money(item.line_total)}</span></div>`).join('')}
            <div class="summary-line"><span>Subtotal</span><span>${money(state.cart.subtotal)}</span></div>
            ${includeShipping ? '<div class="summary-line"><span>Shipping</span><span>Free</span></div>' : ''}
        </div><div class="summary-total"><span>Total</span><strong>${money(state.cart.subtotal)}</strong></div>
        <p class="summary-note">Shipping is free for this student project demo. Payment is collected on delivery.</p>
        <button class="button button-primary button-wide" data-action="${action}" ${items.length ? '' : 'disabled'}>${button} <span>↗</span></button>`;
    }

    function renderCart() {
        const container = $('#cartItems');
        if (!container) return;
        const items = state.cart.items;
        if (!items.length) {
            container.innerHTML = `<div class="empty-cart"><div class="empty-icon">✦</div><h2>Your cart is waiting for a little something.</h2><p>Explore the collection and add something you love.</p><a class="button button-primary" href="#products">Explore products <span>↗</span></a></div>`;
            $('#cartSummary').innerHTML = `<h2>Order summary</h2><p class="summary-note">Add a product to see your order total.</p><div class="summary-total"><span>Total</span><strong>${money(0)}</strong></div>`;
            return;
        }
        container.innerHTML = `<div class="cart-list">${items.map(item => {
            const image = imageURL(item.image_url);
            return `
            <article class="cart-item">
                <div class="cart-item-art ${image ? '' : 'image-fallback'}">
                    ${image ? `<img class="remote-image cart-photo" src="${image}" alt="${escapeHTML(item.name)}" loading="lazy" decoding="async">` : ''}
                    <span class="product-icon" aria-hidden="true">${escapeHTML(item.icon)}</span>
                </div>
                <div><h3>${escapeHTML(item.name)}</h3><p>${money(item.price)} each · ${item.stock} available</p>
                    <div class="cart-item-actions"><div class="quantity-control"><button data-cart-quantity="${item.id}" data-delta="-1" aria-label="Decrease ${escapeHTML(item.name)} quantity">−</button><input value="${item.quantity}" aria-label="${escapeHTML(item.name)} quantity" readonly><button data-cart-quantity="${item.id}" data-delta="1" aria-label="Increase ${escapeHTML(item.name)} quantity" ${item.quantity >= item.stock ? 'disabled' : ''}>＋</button></div><button class="remove-button" data-remove="${item.id}">Remove</button></div>
                </div><span class="cart-item-price">${money(item.line_total)}</span>
            </article>`;
        }).join('')}</div><p style="margin:12px 0 0;color:var(--muted);font-size:10px">Need more? <a class="text-link" href="#products">Continue shopping ↗</a></p>`;
        $('#cartSummary').innerHTML = summaryMarkup('Order summary', 'Proceed to checkout', 'checkout');
    }

    function renderCheckoutSummary() {
        $('#checkoutSummary').innerHTML = summaryMarkup('Your order', 'Place order below', 'noop');
        const button = $('#checkoutSummary [data-action="noop"]');
        if (button) button.remove();
        const form = $('#checkoutForm');
        if (form && state.user) {
            form.elements.name.value = state.user.name || '';
            form.elements.contact.value = state.user.contact || '';
            form.elements.address.value = state.user.address || '';
        }
    }

    function renderProfile() {
        if (!state.user) {
            $('#profileHeading').textContent = 'friend.';
            $('#profileContent').innerHTML = `<div class="empty-state"><h2>Your account lives here</h2><p>Sign in or create an account to see your profile and orders.</p><button class="button button-primary" data-action="auth">Sign in / register <span>↗</span></button></div>`;
            return;
        }
        $('#profileHeading').textContent = `${state.user.name.split(' ')[0]}.`;
        $('#profileContent').innerHTML = `<div class="profile-layout">
            <section class="profile-card"><h2>Your details</h2><p class="profile-email">${escapeHTML(state.user.email)}</p>
                <form class="profile-form" id="profileForm">
                    <label>Full name<input name="name" value="${escapeHTML(state.user.name)}" maxlength="100" required></label>
                    <label>Contact number<input name="contact" type="tel" value="${escapeHTML(state.user.contact || '')}" maxlength="30" placeholder="+63 9XX XXX XXXX"></label>
                    <label>Default address<textarea name="address" rows="3" maxlength="500">${escapeHTML(state.user.address || '')}</textarea></label>
                    <div class="profile-footer"><button class="button button-primary" type="submit">Save details</button><button class="outline-button" type="button" data-action="logout">Sign out</button></div>
                </form>
            </section>
            <section class="orders-card"><h2>Your orders</h2>${state.orders.length ? state.orders.map(order => `
                <div class="order-row"><div><button data-order="${Number(order.id)}">${escapeHTML(order.reference)}</button><p>${escapeHTML(new Date(order.created_at).toLocaleDateString())} · ${escapeHTML(order.status)}</p></div><strong>${money(order.total)}</strong></div>
            `).join('') : '<p class="empty-state">No orders yet. Your first good find is waiting.</p>'}</section>
        </div>`;
    }

    function renderConfirmation(order) {
        state.lastOrder = order;
        $('#confirmationContent').innerHTML = `<div class="confirmation-check">✓</div><p class="eyebrow">IT’S OFFICIALLY YOURS</p><h1>Order <em>placed!</em></h1>
            <p>Thanks, ${escapeHTML(order.customer_name)}. We’ve saved your order and delivery details.</p>
            <div class="order-reference"><span>YOUR ORDER REFERENCE</span><strong>${escapeHTML(order.reference)}</strong></div>
            <div class="confirmation-details"><div><h3>Delivery details</h3><p>${escapeHTML(order.customer_name)}<br>${escapeHTML(order.contact)}<br>${escapeHTML(order.address)}</p></div>
                <div><h3>Payment</h3><p>${escapeHTML(order.payment_method)}<br>Pay when your order arrives</p></div></div>
            <h3 style="font-size:12px">Order summary</h3>
            <div class="summary-lines">${order.items.map(item => `<div class="summary-line"><span>${escapeHTML(item.product_name)} × ${item.quantity}</span><span>${money(Number(item.unit_price) * Number(item.quantity))}</span></div>`).join('')}</div>
            <div class="summary-total"><span>Total</span><strong>${money(order.total)}</strong></div>
            <div class="hero-actions" style="margin-top:24px"><a class="button button-primary" href="#products">Back to shopping <span>↗</span></a><a class="button button-quiet" href="#profile">View my orders</a></div>`;
    }

    function setAuthMode(mode) {
        state.authMode = mode;
        $$('.auth-tabs button').forEach(button => button.classList.toggle('active', button.dataset.authMode === mode));
        const registering = mode === 'register';
        $('#authNameWrap').hidden = !registering;
        $('#authNameWrap').querySelector('input').required = registering;
        $('#authTitle').innerHTML = registering ? 'Make yourself <em>at home.</em>' : 'Good to have <em>you here.</em>';
        $('#authSubmit').innerHTML = `${registering ? 'Create account' : 'Sign in'} <span>↗</span>`;
        $('#passwordHint').hidden = !registering;
        $('#authForm [name="password"]').autocomplete = registering ? 'new-password' : 'current-password';
    }

    function setView(route) {
        const routes = ['home', 'products', 'categories', 'product', 'cart', 'checkout', 'confirmation', 'profile'];
        const view = routes.includes(route) ? route : 'home';
        $$('.view').forEach(section => { section.hidden = section.id !== `${view}View`; });
        $$('.main-nav a').forEach(link => link.classList.toggle('active', link.dataset.nav === (view === 'product' ? 'products' : view)));
        $('#mainNav').classList.remove('open');
        $('#menuToggle').setAttribute('aria-expanded', 'false');
        if (view === 'product') renderProduct(location.hash.split('/')[1]);
        if (view === 'cart') renderCart();
        if (view === 'checkout') renderCheckoutSummary();
        if (view === 'profile') renderProfile();
        if (view !== 'home' && view !== 'categories') window.scrollTo({ top: 0, behavior: 'smooth' });
        if (view === 'categories') {
            $('#homeView').hidden = false;
            setTimeout(() => $('#categories').scrollIntoView({ behavior: 'smooth' }), 0);
        }
    }

    function navigate() {
        const [route, parameter] = location.hash.replace(/^#/, '').split('/');
        if (route === 'products') {
            const requestedCategory = parameter ? decodeURIComponent(parameter) : 'All';
            const validCategories = ['All', ...state.categories.map(category => category.name)];
            state.category = validCategories.includes(requestedCategory) ? requestedCategory : 'All';
            renderCatalog();
        }
        setView(route || 'home');
        if (route === 'products') renderCatalog();
    }

    function openAuth(pendingCheckout = false) {
        state.pendingCheckout = pendingCheckout;
        setAuthMode('login');
        $('#authForm').reset();
        $('#authDialog').showModal();
    }

    async function refresh() {
        const data = await api('init', null, 'GET');
        state.csrf = data.csrf;
        state.categories = data.categories;
        state.products = data.products;
        state.user = data.user;
        state.orders = data.orders;
        state.cart = data.cart;
        $('#navCount').textContent = cartCount();
        $('#profileLabel').textContent = state.user ? state.user.name.split(' ')[0] : 'Sign in';
        $('#profileButton .avatar').textContent = state.user ? state.user.name.trim().charAt(0).toUpperCase() : '☺';
        renderCategories();
        renderFeatured();
        renderCatalog();
        renderCart();
        renderProfile();
        $('#searchInput').value = state.search;
        if (location.hash === '#checkout' && !state.user) {
            openAuth(true);
            location.hash = '#cart';
        }
    }

    async function addToCart(productId, quantity = 1) {
        try {
            const result = await api('cart_add', { product_id: Number(productId), quantity: Number(quantity) });
            setCart(result.cart);
            notify('Added to your cart.');
        } catch (error) { showError(error); }
    }

    async function updateCart(productId, quantity) {
        try {
            const result = await api('cart_update', { product_id: Number(productId), quantity: Number(quantity) });
            setCart(result.cart);
        } catch (error) { showError(error); }
    }

    document.addEventListener('click', async event => {
        const target = event.target.closest('button, a, [data-product]');
        if (!target) return;
        if (target.matches('[data-product]')) {
            location.hash = `#product/${target.dataset.product}`;
            return;
        }
        if (target.matches('[data-add]')) {
            const detailQty = $('#detailQuantity');
            await addToCart(target.dataset.add, detailQty ? Number(detailQty.value) : 1);
            return;
        }
        if (target.matches('[data-category]')) {
            state.category = target.dataset.category;
            location.hash = `#products/${encodeURIComponent(state.category)}`;
            return;
        }
        if (target.matches('[data-filter]')) {
            state.category = target.dataset.filter;
            renderCatalog();
            return;
        }
        if (target.matches('[data-quantity]')) {
            const input = $('#detailQuantity');
            input.value = Math.max(1, Math.min(Number(input.max), Number(input.value) + Number(target.dataset.quantity)));
            return;
        }
        if (target.matches('[data-cart-quantity]')) {
            const item = state.cart.items.find(entry => Number(entry.id) === Number(target.dataset.cartQuantity));
            if (item) await updateCart(item.id, Number(item.quantity) + Number(target.dataset.delta));
            return;
        }
        if (target.matches('[data-remove]')) {
            await updateCart(target.dataset.remove, 0);
            notify('Removed from your cart.');
            return;
        }
        if (target.matches('[data-action="checkout"]')) {
            if (!state.cart.items.length) return;
            if (!state.user) { openAuth(true); return; }
            location.hash = '#checkout';
            return;
        }
        if (target.matches('[data-action="auth"]')) { openAuth(); return; }
        if (target.matches('[data-action="logout"]')) {
            try {
                await api('logout');
                await refresh();
                location.hash = '#home';
                notify('You have signed out.');
            } catch (error) { showError(error); }
            return;
        }
        if (target.matches('[data-order]')) {
            try {
                const result = await api('order', { id: target.dataset.order }, 'GET');
                const order = result.order;
                $('#orderDetails').innerHTML = `<p class="eyebrow">ORDER DETAILS</p><h2>${escapeHTML(order.reference)}</h2>
                    <p class="form-hint">${escapeHTML(new Date(order.created_at).toLocaleString())} · ${escapeHTML(order.status)}</p>
                    <div class="confirmation-details"><div><h3>Delivery</h3><p>${escapeHTML(order.customer_name)}<br>${escapeHTML(order.contact)}<br>${escapeHTML(order.shipping_address)}</p></div><div><h3>Payment</h3><p>${escapeHTML(order.payment_method)}</p></div></div>
                    <div class="summary-lines">${order.items.map(item => `<div class="summary-line"><span>${escapeHTML(item.product_name)} × ${item.quantity}</span><span>${money(Number(item.unit_price) * Number(item.quantity))}</span></div>`).join('')}</div><div class="summary-total"><span>Total</span><strong>${money(order.total)}</strong></div>`;
                $('#orderDialog').showModal();
            } catch (error) { showError(error); }
        }
    });

    document.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.target;
        if (form.id === 'authForm') {
            const formData = new FormData(form);
            const action = state.authMode === 'register' ? 'register' : 'login';
            try {
                await api(action, Object.fromEntries(formData.entries()));
                $('#authDialog').close();
                await refresh();
                notify(action === 'register' ? 'Welcome to ShopEase!' : 'Welcome back!');
                if (state.pendingCheckout) {
                    state.pendingCheckout = false;
                    location.hash = '#checkout';
                } else {
                    location.hash = '#profile';
                }
            } catch (error) { showError(error); }
        }
        if (form.id === 'checkoutForm') {
            const submit = form.querySelector('[type=submit]');
            submit.disabled = true;
            try {
                const result = await api('checkout', Object.fromEntries(new FormData(form).entries()));
                await refresh();
                renderConfirmation(result.order);
                location.hash = '#confirmation';
                notify('Your order has been placed.');
            } catch (error) {
                showError(error);
                if (error.message.includes('log in')) openAuth(true);
            } finally { submit.disabled = false; }
        }
        if (form.id === 'profileForm') {
            const submit = form.querySelector('[type=submit]');
            submit.disabled = true;
            try {
                await api('profile_update', Object.fromEntries(new FormData(form).entries()));
                await refresh();
                renderProfile();
                notify('Your details have been saved.');
            } catch (error) { showError(error); }
            finally { submit.disabled = false; }
        }
    });

    $('#searchToggle').addEventListener('click', () => {
        const search = $('#headerSearch');
        if (window.matchMedia('(max-width: 650px)').matches) {
            $('#mainNav').classList.remove('open');
            $('#menuToggle').setAttribute('aria-expanded', 'false');
            search.classList.toggle('open');
        }
        $('#searchInput').focus();
    });
    $('#searchInput').addEventListener('input', event => {
        state.search = event.target.value;
        renderCatalog();
        if (state.search && !['products', 'product'].includes(location.hash.slice(1).split('/')[0])) location.hash = '#products';
    });
    $('#clearSearch').addEventListener('click', () => {
        state.search = '';
        $('#searchInput').value = '';
        renderCatalog();
    });
    $('#sortProducts').addEventListener('change', renderCatalog);
    $('#profileButton').addEventListener('click', () => {
        if (state.user) location.hash = '#profile';
        else openAuth();
    });
    $('#menuToggle').addEventListener('click', () => {
        const nav = $('#mainNav');
        $('#headerSearch').classList.remove('open');
        nav.classList.toggle('open');
        $('#menuToggle').setAttribute('aria-expanded', nav.classList.contains('open') ? 'true' : 'false');
    });
    $('#closeAuth').addEventListener('click', () => $('#authDialog').close());
    $('#closeOrder').addEventListener('click', () => $('#orderDialog').close());
    $$('.auth-tabs button').forEach(button => button.addEventListener('click', () => setAuthMode(button.dataset.authMode)));
    $('#backToProducts').addEventListener('click', () => { location.hash = '#products'; });
    $$('[data-route="cart"]').forEach(button => button.addEventListener('click', () => { location.hash = '#cart'; }));
    window.addEventListener('hashchange', navigate);
    document.addEventListener('error', event => {
        const image = event.target;
        if (image instanceof HTMLImageElement && image.classList.contains('remote-image')) {
            image.parentElement.classList.add('image-fallback');
            image.remove();
        }
    }, true);
    document.addEventListener('keydown', event => {
        const card = event.target.closest?.('[data-product]');
        if (card && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            location.hash = `#product/${card.dataset.product}`;
        }
    });

    navigate();
    refresh().then(navigate).catch(showError);
})();
