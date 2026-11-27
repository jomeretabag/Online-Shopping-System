# ShopEase — Online Shopping System

## What is in this project

`index.html` is the four-slide ShopEase project presentation. The working store is served from `index.php`; XAMPP's Apache normally prioritizes `index.php` when opening the project folder.

| File | Purpose |
| --- | --- |
| `index.php` | Store interface and page layout |
| `assets/style.css` | Responsive ShopEase theme |
| `assets/app.js` | Product browsing, search, cart, account, checkout, and order views |
| `api.php` | PHP JSON endpoints, sessions, validation, cart persistence, and order processing |
| `config.php` | PDO/MySQL connection settings |
| `database.sql` | Database tables and 20 catalog products across four categories |
| `index.html` | Original project presentation |

The interface uses HTML, CSS, and vanilla JavaScript; the backend uses PHP 8 and MySQL. The 20 sample product and category photos are loaded from Pexels, so an internet connection is needed to display them.

## Run with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open `http://localhost/Online%20Shopping%20System/`.
3. In phpMyAdmin, select **Import**, choose this project's `database.sql`, and import it. The SQL creates the `online_shopping_system` database, sample catalog, persistent session carts, and order tables.
4. If your MySQL connection differs from the local XAMPP defaults, edit the environment variables or the fallback values in `config.php`:
   - `SHOP_DB_HOST` — defaults to `127.0.0.1`
   - `SHOP_DB_PORT` — defaults to `3307` for this XAMPP installation
   - `SHOP_DB_NAME` — defaults to `online_shopping_system`
   - `SHOP_DB_USER` — defaults to `root`
   - `SHOP_DB_PASSWORD` — defaults to an empty password

The original presentation remains available directly at `http://localhost/Online%20Shopping%20System/index.html`.

If you imported an earlier version of this project's database, import `database.sql` again to add the image and cart tables and seed the updated catalog. Existing accounts and order history are retained.

## Main flow

Browse and search products without an account. Your cart is saved against the PHP session in MySQL; sign in or register with an email and a password of at least eight characters before checkout. Orders use **Cash on Delivery**, are saved to MySQL, and appear in the signed-in profile with their order reference and delivery details.

For a classroom demo, use sample information only. This is a local academic project, not a production deployment.
