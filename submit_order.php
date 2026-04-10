<?php
session_start();
require_once 'config.php';

// ─── Collect & sanitise ────────────────────────────────────────────────────
$name        = sanitizeInput($_POST['name']   ?? '');
$email       = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$phone       = sanitizeInput($_POST['phone']  ?? '');
$milk        = sanitizeInput($_POST['milk']   ?? 'whole');
$size        = sanitizeInput($_POST['size']   ?? 'medium');
$notes       = sanitizeInput($_POST['notes']  ?? '');
$items       = $_POST['items']       ?? [];
$total_pence = (int)($_POST['total_pence'] ?? 0);

// ─── Validation ────────────────────────────────────────────────────────────
if (empty($name) || !$email || empty($phone) || empty($items)) {
    die(errorPage('❌ Please fill in all required fields and select at least one item.', 'order.html'));
}

if (strlen($name) < 2 || strlen($name) > 100) {
    die(errorPage('❌ Please enter a valid name.', 'order.html'));
}

if (!in_array($milk, VALID_MILK)) {
    die(errorPage('❌ Invalid milk selection.', 'order.html'));
}

if (!in_array($size, VALID_SIZES)) {
    die(errorPage('❌ Invalid size selection.', 'order.html'));
}

if ($total_pence <= 0) {
    die(errorPage('❌ Order total is invalid. Please select items.', 'order.html'));
}

// Sanitise item list — only allow known item slugs (alphanumeric + underscore)
$cleanItems = array_filter($items, fn($i) => preg_match('/^[a-z_]{2,40}$/', $i));
if (empty($cleanItems)) {
    die(errorPage('❌ No valid items selected.', 'order.html'));
}

$itemsJson = json_encode(array_values($cleanItems));

// ─── Generate order reference ──────────────────────────────────────────────
$orderRef = 'BH-' . strtoupper(substr(md5(uniqid()), 0, 8));

// ─── Database insert ───────────────────────────────────────────────────────
try {
    $mysqli = getDbConnection();

    $stmt = $mysqli->prepare(
        "INSERT INTO orders
            (order_ref, customer_name, customer_email, customer_phone,
             items_json, milk_choice, size, notes, total_pence, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())"
    );
    $stmt->bind_param(
        'ssssssssi',
        $orderRef, $name, $email, $phone,
        $itemsJson, $milk, $size, $notes, $total_pence
    );

    if ($stmt->execute()) {
        $_SESSION['order_ref']   = $orderRef;
        $_SESSION['order_name']  = $name;
        $_SESSION['order_email'] = $email;
        $_SESSION['order_total'] = $total_pence;
        $_SESSION['order_items'] = $cleanItems;
        include 'thankyou.html';
    } else {
        throw new Exception('Order insert failed');
    }

    $stmt->close();
    $mysqli->close();

} catch (Exception $e) {
    error_log('[BrewHaven] Order error: ' . $e->getMessage());
    die(errorPage(
        DEBUG_MODE ? '❌ Error: ' . $e->getMessage() : '❌ We could not place your order. Please try again.',
        'order.html'
    ));
}

// ─── Helper ────────────────────────────────────────────────────────────────
function errorPage(string $msg, string $back): string {
    return sprintf(
        '<div style="font-family:Lato,sans-serif;background:#1a0a00;color:#f5f0e8;
            text-align:center;padding:100px 20px;min-height:100vh;font-size:18px;">
            %s<br><br>
            <a href="%s" style="color:#c8963e;text-decoration:none;">← Go Back</a>
        </div>',
        htmlspecialchars($msg, ENT_QUOTES),
        htmlspecialchars($back, ENT_QUOTES)
    );
}
?>
