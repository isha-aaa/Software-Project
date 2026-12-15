<?php
/**
 * Common Helper Functions for UrbanCart
 * Handles sessions, authentication, security escaping, flash messages, and cart helpers.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Safely escape HTML output to prevent XSS attacks.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format a numeric price cleanly (e.g., $49.99).
 */
function formatPrice(float|int|string $amount): string
{
    return '$' . number_format((float)$amount, 2);
}

/**
 * Generate or return the current session CSRF token.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify a submitted CSRF token from a POST form.
 */
function verifyCsrfToken(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Store a one-time flash notification in the session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // 'success', 'error', 'info'
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash notification.
 */
function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Redirect helper.
 */
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/**
 * Authentication helpers.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function currentUserId(): ?int
{
    return isLoggedIn() ? (int)$_SESSION['user_id'] : null;
}

function requireLogin(string $redirectTo = 'login.php'): void
{
    if (!isLoggedIn()) {
        setFlash('info', 'Please log in to continue.');
        redirect($redirectTo);
    }
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        setFlash('error', 'Admin login required to access this page.');
        redirect('login.php');
    }
}

/**
 * Get or create the shopping cart ID for the currently logged-in user.
 */
function getOrCreateCartId(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT id FROM cart WHERE user_id = ?');
    $stmt->execute([$userId]);
    $cart = $stmt->fetch();

    if ($cart) {
        return (int)$cart['id'];
    }

    $insert = $pdo->prepare('INSERT INTO cart (user_id) VALUES (?)');
    $insert->execute([$userId]);
    return (int)$pdo->lastInsertId();
}

/**
 * Count total item quantities in the logged-in user's cart.
 */
function getCartCount(PDO $pdo): int
{
    if (!isLoggedIn()) {
        return 0;
    }
    $stmt = $pdo->prepare('
        SELECT COALESCE(SUM(ci.quantity), 0) AS total
        FROM cart c
        INNER JOIN cart_items ci ON ci.cart_id = c.id
        WHERE c.user_id = ?
    ');
    $stmt->execute([currentUserId()]);
    $row = $stmt->fetch();
    return (int)($row['total'] ?? 0);
}

/**
 * Map order or payment status to a CSS badge class.
 */
function getStatusBadgeClass(string $status): string
{
    return match ($status) {
        'Delivered', 'Paid'          => 'badge-success',
        'Confirmed', 'Processing'    => 'badge-info',
        'Shipped'                    => 'badge-primary',
        'Pending'                    => 'badge-warning',
        'Cancelled', 'Failed'        => 'badge-danger',
        'Refunded'                   => 'badge-neutral',
        default                      => 'badge-neutral',
    };
}

/**
 * Generate a unique readable order number (e.g., UC-20261215-482910).
 */
function generateOrderNumber(): string
{
    return 'UC-' . date('Ymd') . '-' . random_int(100000, 999999);
}

/**
 * Handle optional product image upload in admin panel.
 * Returns relative image path on success, or null if no file was uploaded.
 */
function handleProductImageUpload(array $file, string &$error): ?string
{
    if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Failed to upload image file.';
        return null;
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] > $maxSize) {
        $error = 'Image size must be 2 MB or less.';
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    if (!in_array($ext, $allowed, true)) {
        $error = 'Allowed image formats: JPG, PNG, WEBP, GIF, SVG.';
        return null;
    }

    $uploadDir = dirname(__DIR__) . '/assets/images/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newFilename = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = $uploadDir . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $error = 'Could not save uploaded image.';
        return null;
    }

    return 'assets/images/uploads/' . $newFilename;
}
