<?php
declare(strict_types=1);

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/config.php';

function respond(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function input(): array
{
    $data = json_decode((string) file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function requireLogin(): int
{
    if (empty($_SESSION['user_id'])) {
        respond(['error' => 'Please log in to continue.'], 401);
    }
    return (int) $_SESSION['user_id'];
}

function currentCartKey(): string
{
    return hash('sha256', session_id());
}

function findCartId(PDO $pdo, bool $create = false): ?int
{
    $key = currentCartKey();
    $statement = $pdo->prepare('SELECT id FROM carts WHERE session_key = ?');
    $statement->execute([$key]);
    $cartId = $statement->fetchColumn();
    if ($cartId !== false) {
        return (int) $cartId;
    }
    if (!$create) {
        return null;
    }

    $statement = $pdo->prepare('INSERT INTO carts (user_id, session_key) VALUES (?, ?)');
    $statement->execute([$_SESSION['user_id'] ?? null, $key]);
    return (int) $pdo->lastInsertId();
}

function rekeyCartSession(PDO $pdo, ?int $userId): void
{
    $previousKey = currentCartKey();
    session_regenerate_id(true);
    $statement = $pdo->prepare(
        'UPDATE carts SET session_key = ?, user_id = ? WHERE session_key = ?'
    );
    $statement->execute([currentCartKey(), $userId, $previousKey]);
}

function cartData(PDO $pdo): array
{
    $cartId = findCartId($pdo);
    if ($cartId === null) {
        return ['items' => [], 'subtotal' => 0];
    }

    $statement = $pdo->prepare(
        'SELECT p.id, p.name, p.description, p.price, p.stock, p.icon, p.image_url,
                p.category_id, c.name AS category, ci.quantity
         FROM cart_items ci
         JOIN products p ON p.id = ci.product_id
         JOIN categories c ON c.id = p.category_id
         WHERE ci.cart_id = ? ORDER BY ci.id'
    );
    $statement->execute([$cartId]);

    $items = [];
    $subtotal = 0.0;
    foreach ($statement->fetchAll() as $product) {
        $quantity = min((int) $product['quantity'], (int) $product['stock']);
        if ($quantity < 1) {
            $delete = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?');
            $delete->execute([$cartId, $product['id']]);
            continue;
        }
        if ($quantity !== (int) $product['quantity']) {
            $update = $pdo->prepare(
                'UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?'
            );
            $update->execute([$quantity, $cartId, $product['id']]);
        }
        $lineTotal = (float) $product['price'] * $quantity;
        $subtotal += $lineTotal;
        $items[] = [
            'id' => (int) $product['id'],
            'name' => $product['name'],
            'description' => $product['description'],
            'price' => (float) $product['price'],
            'stock' => (int) $product['stock'],
            'icon' => $product['icon'],
            'image_url' => $product['image_url'],
            'category' => $product['category'],
            'quantity' => $quantity,
            'line_total' => $lineTotal,
        ];
    }

    return ['items' => $items, 'subtotal' => $subtotal];
}

function validText($value, int $maximum): bool
{
    return is_string($value) && trim($value) !== '' && mb_strlen(trim($value)) <= $maximum;
}

try {
    $pdo = database();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $payload = $method === 'POST' ? input() : [];
    $action = $method === 'POST'
        ? (string) ($payload['action'] ?? '')
        : (string) ($_GET['action'] ?? 'init');

    if ($method === 'POST') {
        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            respond(['error' => 'Your session expired. Refresh the page and try again.'], 419);
        }
    }

    if ($action === 'init' && $method === 'GET') {
        $categories = $pdo->query(
            'SELECT id, name, icon, image_url FROM categories ORDER BY name'
        )->fetchAll();
        $products = $pdo->query(
            'SELECT p.id, p.name, p.description, p.price, p.stock, p.icon, p.image_url,
                    p.featured, c.name AS category
             FROM products p JOIN categories c ON c.id = p.category_id
             ORDER BY p.id'
        )->fetchAll();
        $user = null;
        $orders = [];
        if (!empty($_SESSION['user_id'])) {
            $statement = $pdo->prepare(
                'SELECT id, name, email, contact, address FROM users WHERE id = ?'
            );
            $statement->execute([(int) $_SESSION['user_id']]);
            $user = $statement->fetch() ?: null;
            if ($user) {
                $statement = $pdo->prepare(
                    'SELECT id, reference, total, status, created_at FROM orders
                     WHERE user_id = ? ORDER BY created_at DESC'
                );
                $statement->execute([(int) $user['id']]);
                $orders = $statement->fetchAll();
            } else {
                unset($_SESSION['user_id']);
            }
        }
        usort($products, static function (array $first, array $second): int {
            return (int) $second['featured'] <=> (int) $first['featured']
                ?: (int) $first['id'] <=> (int) $second['id'];
        });
        respond([
            'csrf' => $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32)),
            'categories' => $categories,
            'products' => $products,
            'user' => $user,
            'orders' => $orders,
            'cart' => cartData($pdo),
        ]);
    }

    if ($action === 'register' && $method === 'POST') {
        $name = trim((string) ($payload['name'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $password = (string) ($payload['password'] ?? '');
        if (!validText($name, 100) || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 190 || strlen($password) < 8 || strlen($password) > 72) {
            respond(['error' => 'Enter a name, valid email, and password with at least 8 characters.'], 422);
        }
        $statement = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)'
        );
        try {
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                respond(['error' => 'An account with that email already exists.'], 409);
            }
            throw $exception;
        }
        $_SESSION['user_id'] = (int) $pdo->lastInsertId();
        rekeyCartSession($pdo, (int) $_SESSION['user_id']);
        respond(['message' => 'Your account is ready.']);
    }

    if ($action === 'login' && $method === 'POST') {
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $password = (string) ($payload['password'] ?? '');
        $statement = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $statement->execute([$email]);
        $user = $statement->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            respond(['error' => 'Email or password is incorrect.'], 401);
        }
        $_SESSION['user_id'] = (int) $user['id'];
        rekeyCartSession($pdo, (int) $user['id']);
        respond(['message' => 'You are now signed in.']);
    }

    if ($action === 'logout' && $method === 'POST') {
        $_SESSION = [];
        rekeyCartSession($pdo, null);
        respond(['message' => 'You have been signed out.']);
    }

    if ($action === 'cart_add' && $method === 'POST') {
        $productId = filter_var($payload['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($payload['quantity'] ?? 1, FILTER_VALIDATE_INT);
        if (!$productId || !$quantity || $quantity < 1 || $quantity > 99) {
            respond(['error' => 'Choose a valid product quantity.'], 422);
        }
        $statement = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
        $statement->execute([$productId]);
        $product = $statement->fetch();
        if (!$product) {
            respond(['error' => 'That product is no longer available.'], 404);
        }
        $cartId = findCartId($pdo, true);
        $statement = $pdo->prepare(
            'SELECT quantity FROM cart_items WHERE cart_id = ? AND product_id = ?'
        );
        $statement->execute([$cartId, $productId]);
        $current = (int) ($statement->fetchColumn() ?: 0);
        if ($current + $quantity > (int) $product['stock']) {
            respond(['error' => 'There is not enough stock for that quantity.'], 422);
        }
        $statement = $pdo->prepare(
            'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
        );
        $statement->execute([$cartId, $productId, $current + $quantity]);
        respond(['cart' => cartData($pdo)]);
    }

    if ($action === 'cart_update' && $method === 'POST') {
        $productId = filter_var($payload['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($payload['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$productId || $quantity === false || $quantity < 0) {
            respond(['error' => 'Choose a valid cart quantity.'], 422);
        }
        $cartId = findCartId($pdo);
        if ($cartId === null) {
            respond(['cart' => cartData($pdo)]);
        }
        if ($quantity === 0) {
            $statement = $pdo->prepare(
                'DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?'
            );
            $statement->execute([$cartId, $productId]);
        } else {
            $statement = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
            $statement->execute([$productId]);
            $product = $statement->fetch();
            if (!$product) {
                $statement = $pdo->prepare(
                    'DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?'
                );
                $statement->execute([$cartId, $productId]);
                respond(['error' => 'That product is no longer available.'], 404);
            }
            if ($quantity > (int) $product['stock']) {
                respond(['error' => 'Quantity cannot exceed available stock.'], 422);
            }
            $statement = $pdo->prepare(
                'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)'
            );
            $statement->execute([$cartId, $productId, $quantity]);
        }
        respond(['cart' => cartData($pdo)]);
    }

    if ($action === 'profile_update' && $method === 'POST') {
        $userId = requireLogin();
        $name = trim((string) ($payload['name'] ?? ''));
        $contact = trim((string) ($payload['contact'] ?? ''));
        $address = trim((string) ($payload['address'] ?? ''));
        if (!validText($name, 100) || mb_strlen($contact) > 30 || mb_strlen($address) > 500) {
            respond(['error' => 'Enter a name; contact and address must be within their length limits.'], 422);
        }
        if ($contact !== '' && !preg_match('/^[0-9+().\-\s]{7,30}$/', $contact)) {
            respond(['error' => 'Enter a valid contact number.'], 422);
        }
        $statement = $pdo->prepare('UPDATE users SET name = ?, contact = ?, address = ? WHERE id = ?');
        $statement->execute([$name, $contact, $address, $userId]);
        respond(['message' => 'Profile updated.']);
    }

    if ($action === 'checkout' && $method === 'POST') {
        $userId = requireLogin();
        $name = trim((string) ($payload['name'] ?? ''));
        $contact = trim((string) ($payload['contact'] ?? ''));
        $address = trim((string) ($payload['address'] ?? ''));
        if (!validText($name, 100) || !preg_match('/^[0-9+().\-\s]{7,30}$/', $contact)
            || !validText($address, 500) || ($payload['payment_method'] ?? '') !== 'Cash on Delivery') {
            respond(['error' => 'Provide a valid name, contact number, shipping address, and Cash on Delivery payment.'], 422);
        }
        $cartId = findCartId($pdo);
        if ($cartId === null) {
            respond(['error' => 'Your cart is empty. Add a product before checkout.'], 422);
        }

        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                'SELECT p.id, p.name, p.price, p.stock, ci.quantity
                 FROM cart_items ci
                 JOIN products p ON p.id = ci.product_id
                 WHERE ci.cart_id = ? ORDER BY p.id FOR UPDATE'
            );
            $statement->execute([$cartId]);
            $products = $statement->fetchAll();
            if (!$products) {
                throw new DomainException('Your cart is empty. Add a product before checkout.');
            }
            $total = 0.0;
            foreach ($products as $product) {
                $quantity = (int) $product['quantity'];
                if ($quantity < 1 || $quantity > (int) $product['stock']) {
                    throw new DomainException('A cart quantity exceeds the available stock. Please review your cart.');
                }
                $total += (float) $product['price'] * $quantity;
            }

            $reference = 'OSS-' . strtoupper(bin2hex(random_bytes(4)));
            $statement = $pdo->prepare(
                'INSERT INTO orders (user_id, reference, customer_name, contact, shipping_address, payment_method, total)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([$userId, $reference, $name, $contact, $address, 'Cash on Delivery', $total]);
            $orderId = (int) $pdo->lastInsertId();
            $insertItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $decreaseStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($products as $product) {
                $quantity = (int) $product['quantity'];
                $insertItem->execute([$orderId, $product['id'], $product['name'], $product['price'], $quantity]);
                $decreaseStock->execute([$quantity, $product['id'], $quantity]);
                if ($decreaseStock->rowCount() !== 1) {
                    throw new DomainException('Stock changed during checkout. Please review your cart.');
                }
            }
            $statement = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?');
            $statement->execute([$cartId]);
            $pdo->commit();
            $statement = $pdo->prepare(
                'SELECT product_name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id'
            );
            $statement->execute([$orderId]);
            respond([
                'message' => 'Order placed successfully.',
                'order' => [
                    'id' => $orderId,
                    'reference' => $reference,
                    'customer_name' => $name,
                    'contact' => $contact,
                    'address' => $address,
                    'payment_method' => 'Cash on Delivery',
                    'total' => $total,
                    'items' => $statement->fetchAll(),
                ],
            ]);
        } catch (DomainException $exception) {
            $pdo->rollBack();
            respond(['error' => $exception->getMessage()], 409);
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    if ($action === 'order' && $method === 'GET') {
        $userId = requireLogin();
        $orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$orderId) {
            respond(['error' => 'Choose a valid order.'], 422);
        }
        $statement = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
        $statement->execute([$orderId, $userId]);
        $order = $statement->fetch();
        if (!$order) {
            respond(['error' => 'Order not found.'], 404);
        }
        $statement = $pdo->prepare(
            'SELECT product_name, unit_price, quantity FROM order_items WHERE order_id = ? ORDER BY id'
        );
        $statement->execute([$orderId]);
        $order['items'] = $statement->fetchAll();
        respond(['order' => $order]);
    }

    respond(['error' => 'Unknown request.'], 404);
} catch (PDOException $exception) {
    error_log('Online Shopping System database error: ' . $exception->getMessage());
    respond([
        'error' => 'Database connection failed. Start MySQL in XAMPP, import database.sql in phpMyAdmin, then check config.php.',
    ], 503);
} catch (Throwable $exception) {
    error_log('Online Shopping System error: ' . $exception->getMessage());
    respond(['error' => 'Something went wrong. Please try again.'], 500);
}
