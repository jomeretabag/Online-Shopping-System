<?php
declare(strict_types=1);

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#140d2d">
    <title>Online Shopping System | ShopEase</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="announcement">A little joy, delivered to your door <span>✦</span> Free shipping on demo orders</div>
    <header class="site-header">
        <a class="brand" href="#home" aria-label="ShopEase home">
            <span class="brand-mark">s<span>✦</span></span>
            <span>ShopEase<small>ONLINE SHOPPING SYSTEM</small></span>
        </a>
        <button class="menu-toggle" id="menuToggle" aria-label="Toggle navigation" aria-expanded="false">☰</button>
        <nav class="main-nav" id="mainNav" aria-label="Main navigation">
            <a href="#home" data-nav="home">Home</a>
            <a href="#products" data-nav="products">Products</a>
            <a href="#categories" data-nav="categories">Categories</a>
            <a href="#cart" data-nav="cart">Cart <span class="nav-count" id="navCount">0</span></a>
        </nav>
        <form class="header-search" id="headerSearch" role="search" onsubmit="return false">
            <span aria-hidden="true">⌕</span>
            <input id="searchInput" type="search" placeholder="Search products..." aria-label="Search products">
            <button class="clear-search" id="clearSearch" type="button" aria-label="Clear search">×</button>
        </form>
        <div class="header-actions">
            <button class="icon-button search-toggle" id="searchToggle" aria-label="Open product search">⌕</button>
            <button class="profile-button" id="profileButton"><span class="avatar">☺</span><span id="profileLabel">Sign in</span></button>
        </div>
    </header>

    <main>
        <div class="toast" id="toast" role="status" aria-live="polite"></div>
        <section id="homeView" class="view">
            <section class="hero">
                <div class="hero-copy">
                    <p class="eyebrow"><span class="spark">✦</span> YOUR EVERYDAY, A LITTLE BRIGHTER</p>
                    <h1>Discover products<br><em>you'll love.</em></h1>
                    <p class="hero-description">Explore electronics, clothing, home essentials, and personal-care favorites—all thoughtfully picked for everyday life.</p>
                    <div class="hero-actions">
                        <a class="button button-primary" href="#products">Shop now <span>↗</span></a>
                        <a class="button button-quiet" href="#categories">Browse categories</a>
                    </div>
                    <div class="hero-note"><span class="note-icon">✳</span><span><strong>Easy, friendly shopping</strong><small>Browse · add to cart · checkout</small></span></div>
                </div>
                <div class="hero-art" aria-label="Illustration of a shopping bag">
                    <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
                    <div class="hero-sun"></div><div class="hero-star star-a">✦</div><div class="hero-star star-b">✳</div>
                    <div class="hero-bag"><div class="bag-handle"></div><div class="bag-face"><span>SE</span><small>GOOD FINDS<br>GOOD DAYS</small></div></div>
                    <div class="floating-tag">A LITTLE<br><b>HAPPY</b> ✦</div>
                    <div class="hero-caption">CURATED FOR YOUR EVERYDAY</div>
                </div>
                <div class="hero-bottom"><span>01 — MADE FOR EVERYDAY</span><span>SCROLL TO DISCOVER ↓</span></div>
            </section>

            <section class="section category-section" id="categories">
                <div class="section-heading">
                    <div><p class="eyebrow">FIND YOUR THING</p><h2>Shop by <em>category</em></h2></div>
                    <a class="text-link" href="#products">View all products <span>↗</span></a>
                </div>
                <div class="category-grid" id="categoryGrid"></div>
            </section>

            <section class="section products-section" id="featured">
                <div class="section-heading">
                    <div><p class="eyebrow">GOOD PICKS, GREAT FEELING</p><h2>Featured <em>finds</em></h2></div>
                    <a class="text-link" href="#products">See the collection <span>↗</span></a>
                </div>
                <div class="product-grid" id="featuredGrid"></div>
            </section>

            <section class="section products-section arrivals-section">
                <div class="section-heading">
                    <div><p class="eyebrow">JUST ADDED TO THE SHOP</p><h2>New <em>arrivals</em></h2></div>
                    <a class="text-link" href="#products">Shop all products <span>↗</span></a>
                </div>
                <div class="product-grid" id="newArrivalsGrid"></div>
            </section>

            <section class="promise-strip">
                <div><span>✦</span><p><strong>Easy to explore</strong><small>Find what fits your day</small></p></div>
                <div><span>♡</span><p><strong>Made for real life</strong><small>Useful little favorites</small></p></div>
                <div><span>☻</span><p><strong>Here to help</strong><small>A simple, friendly checkout</small></p></div>
            </section>
        </section>

        <section id="productsView" class="view page-view" hidden>
            <div class="page-intro"><p class="eyebrow">THE SHOP</p><h1>All the <em>good finds.</em></h1><p>Take a look around. There might be something just right for you.</p></div>
            <div class="catalog-toolbar">
                <div id="filterChips" class="filter-chips"></div>
                <label class="sort-label">Sort <select id="sortProducts"><option value="featured">Featured</option><option value="price-low">Price: low to high</option><option value="price-high">Price: high to low</option><option value="name">Name</option></select></label>
            </div>
            <div class="product-grid" id="productGrid"></div>
        </section>

        <section id="productView" class="view page-view" hidden>
            <button class="back-link" id="backToProducts">← Back to the collection</button>
            <div class="detail-layout" id="productDetail"></div>
        </section>

        <section id="cartView" class="view page-view" hidden>
            <div class="page-intro compact-intro"><p class="eyebrow">YOUR LITTLE PILE OF GOOD THINGS</p><h1>Your <em>cart.</em></h1></div>
            <div class="cart-layout"><div id="cartItems"></div><aside class="summary-card" id="cartSummary"></aside></div>
        </section>

        <section id="checkoutView" class="view page-view" hidden>
            <button class="back-link" data-route="cart">← Back to your cart</button>
            <div class="page-intro compact-intro"><p class="eyebrow">ALMOST YOURS</p><h1>Let's get it <em>to you.</em></h1></div>
            <div class="checkout-layout"><form class="form-card" id="checkoutForm"><h2>Delivery details</h2><p class="form-hint">Where should we send your order?</p>
                <label>Full name<input name="name" autocomplete="name" maxlength="100" required></label>
                <label>Contact number<input name="contact" type="tel" autocomplete="tel" maxlength="30" required placeholder="+63 9XX XXX XXXX"></label>
                <label>Shipping address<textarea name="address" autocomplete="street-address" rows="3" maxlength="500" required></textarea></label>
                <fieldset><legend>Payment method</legend><label class="payment-choice"><input type="radio" name="payment_method" value="Cash on Delivery" checked><span><strong>Cash on Delivery</strong><small>Pay when your order arrives</small></span><b>₱</b></label></fieldset>
                <button class="button button-primary button-wide" type="submit">Place my order <span>↗</span></button>
            </form><aside class="summary-card" id="checkoutSummary"></aside></div>
        </section>

        <section id="confirmationView" class="view page-view" hidden>
            <div class="confirmation-card" id="confirmationContent"></div>
        </section>

        <section id="profileView" class="view page-view" hidden>
            <div class="page-intro compact-intro"><p class="eyebrow">YOUR SHOP SPACE</p><h1>Hello, <em id="profileHeading">friend.</em></h1><p>Keep your details up to date and find your previous orders.</p></div>
            <div id="profileContent"></div>
        </section>
    </main>

    <footer class="site-footer">
        <a class="brand footer-brand" href="#home"><span class="brand-mark">s<span>✦</span></span><span>ShopEase<small>ONLINE SHOPPING SYSTEM</small></span></a>
        <p>Everyday finds, with a little extra joy.</p>
        <span class="footer-copy">© 2026 ShopEase · Student project demo</span>
    </footer>

    <dialog class="auth-dialog" id="authDialog" aria-labelledby="authTitle">
        <button class="dialog-close" id="closeAuth" aria-label="Close sign in">×</button>
        <p class="eyebrow">WELCOME TO SHOEASE</p><h2 id="authTitle">Good to have <em>you here.</em></h2>
        <div class="auth-tabs"><button class="active" data-auth-mode="login">Sign in</button><button data-auth-mode="register">Create account</button></div>
        <form id="authForm">
            <label id="authNameWrap" hidden>Your name<input name="name" autocomplete="name" maxlength="100"></label>
            <label>Email address<input name="email" type="email" autocomplete="email" maxlength="190" required></label>
            <label>Password<input name="password" type="password" autocomplete="current-password" minlength="8" maxlength="72" required></label>
            <p class="form-hint" id="passwordHint" hidden>Use at least 8 characters.</p>
            <button class="button button-primary button-wide" id="authSubmit" type="submit">Sign in <span>↗</span></button>
        </form>
        <p class="privacy-note">Your account is only used to save your profile and orders.</p>
    </dialog>

    <dialog class="auth-dialog order-dialog" id="orderDialog"><button class="dialog-close" id="closeOrder" aria-label="Close order details">×</button><div id="orderDetails"></div></dialog>
    <script src="assets/app.js" defer></script>
</body>
</html>
