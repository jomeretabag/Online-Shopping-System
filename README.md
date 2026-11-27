# ShopEase — Online Shopping System

## What is in this project

`index.html` is the four-slide ShopEase project presentation. The working store is served from `index.php`; Apache is configured to open `index.php` first.

| File | Purpose |
| --- | --- |
| `index.php` | Store interface and page layout |
| `assets/style.css` | Responsive ShopEase theme |
| `assets/app.js` | Product browsing, search, cart, account, checkout, and order views |
| `api.php` | PHP JSON endpoints, sessions, validation, cart persistence, and order processing |
| `config.php` | PDO/MySQL connection settings |
| `config.local.php.example` | Private database settings template for deployment |
| `.htaccess` | Opens the PHP store first on Apache and protects private/import files |
| `database.sql` | Database tables and 20 catalog products across four categories |
| `index.html` | Original project presentation |

The interface uses HTML, CSS, and vanilla JavaScript; the backend uses PHP 8 and MySQL. The 20 sample product and category photos are loaded from Pexels, so an internet connection is needed to display them.

## Run with XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. In phpMyAdmin, create and select a database named `online_shopping_system`.
3. Select **Import**, choose this project's `database.sql`, and import it. The SQL creates the sample catalog, persistent session carts, and order tables in the selected database.
4. Open `http://localhost/Online%20Shopping%20System/`.
5. If your MySQL connection differs from the local XAMPP defaults, set environment variables or create `config.local.php` from the example template:
   - `SHOP_DB_HOST` — defaults to `127.0.0.1`
   - `SHOP_DB_PORT` — defaults to `3307` for local XAMPP and `3306` for remote MySQL
   - `SHOP_DB_NAME` — defaults to `online_shopping_system`
   - `SHOP_DB_USER` — defaults to `root`
   - `SHOP_DB_PASSWORD` — defaults to an empty password

## Deploy to InfinityFree

GitHub Pages only hosts static files: it serves the presentation in `index.html` and cannot run PHP, `api.php`, or MySQL. Keep using GitHub Pages for the presentation if you like, but publish the working store on a PHP/MySQL host. The store's public URL will be provided by that host, not GitHub Pages.

1. Create a hosting account and site, then create a MySQL database in the hosting control panel. Copy the exact database host, database name, username, and password shown there.
2. Open the host's phpMyAdmin, select the newly created database, and import `database.sql`. The file intentionally does not create or switch databases; shared hosting requires importing into the database assigned to your account.
3. Copy `config.local.php.example` to `config.local.php`. Fill in the database settings from the control panel. Do not commit or publish `config.local.php`; it is excluded by `.gitignore`.
4. Upload the project files and the `assets` folder into the website's document root (commonly `htdocs`). Include `.htaccess`, `index.php`, `api.php`, `config.php`, and your private `config.local.php`. Do not upload `.gitignore` or the database dump.
5. Open the PHP host's site URL. `.htaccess` tells Apache to load the store (`index.php`) before the presentation (`index.html`).

Keep the GitHub Pages URL for the slide presentation. GitHub Pages cannot become the working store by changing the default file because it does not execute PHP or provide MySQL.

If you imported an earlier version of this project's database, import `database.sql` again to add the image and cart tables and seed the updated catalog. Existing accounts and order history are retained.

## Main flow

Browse and search products without an account. Your cart is saved against the PHP session in MySQL; sign in or register with an email and a password of at least eight characters before checkout. Orders use **Cash on Delivery**, are saved to MySQL, and appear in the signed-in profile with their order reference and delivery details.

For a classroom demo, use sample information only. This is a local academic project, not a production deployment.
