<?php
/**
 * BrewHaven Coffee — REST API
 * Same pattern as Aviz Academy api.php
 *
 * GET  /health        → system health check
 * GET  /menu          → full menu items
 * GET  /stats         → order + reservation counts
 * POST /order         → place an order
 * POST /reservation   → make a reservation
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200); exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$path   = $_SERVER['PATH_INFO'] ?? '/';

try {
    match ($method) {
        'GET'  => handleGet($path),
        'POST' => handlePost($path),
        default => sendResponse(405, ['error' => 'Method not allowed']),
    };
} catch (Exception $e) {
    sendResponse(500, ['error' => 'Internal server error']);
}

// ─── GET Routes ────────────────────────────────────────────────────────────

function handleGet(string $path): void {
    match ($path) {
        '/health'  => getHealth(),
        '/menu'    => getMenu(),
        '/stats'   => getStats(),
        default    => sendResponse(404, ['error' => 'Endpoint not found']),
    };
}

function getHealth(): void {
    sendResponse(200, [
        'status'  => 'ok',
        'app'     => APP_NAME,
        'version' => APP_VERSION,
        'time'    => date('c'),
    ]);
}

function getMenu(): void {
    $menu = [
        'espresso' => [
            ['name' => 'Espresso',    'price_pence' => 250, 'vegan' => true],
            ['name' => 'Flat White',  'price_pence' => 380, 'vegan' => false],
            ['name' => 'Oat Latte',   'price_pence' => 420, 'vegan' => true],
            ['name' => 'Cappuccino',  'price_pence' => 360, 'vegan' => false],
            ['name' => 'Cortado',     'price_pence' => 340, 'vegan' => false],
            ['name' => 'Americano',   'price_pence' => 300, 'vegan' => true],
        ],
        'cold' => [
            ['name' => 'Cold Brew',                  'price_pence' => 400, 'vegan' => true],
            ['name' => 'Salted Caramel Cold Brew',   'price_pence' => 450, 'vegan' => false],
            ['name' => 'Iced Matcha Latte',          'price_pence' => 420, 'vegan' => true],
        ],
        'filter' => [
            ['name' => 'V60 Pour Over',   'price_pence' => 480, 'vegan' => true],
            ['name' => 'Batch Filter',    'price_pence' => 280, 'vegan' => true],
            ['name' => 'Chemex (2-cup)', 'price_pence' => 750, 'vegan' => true],
        ],
        'tea' => [
            ['name' => 'Matcha Oat Latte',  'price_pence' => 420, 'vegan' => true],
            ['name' => 'Masala Chai Latte', 'price_pence' => 380, 'vegan' => false],
            ['name' => 'Hot Chocolate',     'price_pence' => 380, 'vegan' => false],
        ],
        'food' => [
            ['name' => 'Butter Croissant', 'price_pence' => 290, 'vegan' => false],
            ['name' => 'Almond Croissant', 'price_pence' => 350, 'vegan' => false],
            ['name' => 'Banana Bread',     'price_pence' => 320, 'vegan' => true],
            ['name' => 'Avocado Toast',    'price_pence' => 750, 'vegan' => true],
            ['name' => 'Granola Bowl',     'price_pence' => 650, 'vegan' => true],
        ],
    ];

    sendResponse(200, [
        'menu'         => $menu,
        'total_items'  => array_sum(array_map('count', $menu)),
        'categories'   => array_keys($menu),
    ]);
}

function getStats(): void {
    $conn = getDbConnection();

    $orderCount = $conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'];
    $resCount   = $conn->query("SELECT COUNT(*) AS c FROM reservations")->fetch_assoc()['c'];
    $todayOrders= $conn->query("SELECT COUNT(*) AS c FROM orders WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['c'];

    $conn->close();

    sendResponse(200, [
        'total_orders'       => (int)$orderCount,
        'total_reservations' => (int)$resCount,
        'orders_today'       => (int)$todayOrders,
        'shop'               => APP_NAME,
    ]);
}

// ─── POST Routes ───────────────────────────────────────────────────────────

function handlePost(string $path): void {
    match ($path) {
        '/order'       => postOrder(),
        '/reservation' => postReservation(),
        default        => sendResponse(404, ['error' => 'Endpoint not found']),
    };
}

function postOrder(): void {
    $input = json_decode(file_get_contents('php://input'), true);

    $required = ['name', 'email', 'phone', 'items'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            sendResponse(400, ['error' => "Missing required field: $field"]);
            return;
        }
    }

    $name        = sanitizeInput($input['name']);
    $email       = filter_var($input['email'], FILTER_VALIDATE_EMAIL);
    $phone       = sanitizeInput($input['phone']);
    $items       = $input['items'];
    $milk        = sanitizeInput($input['milk'] ?? 'whole');
    $size        = sanitizeInput($input['size'] ?? 'medium');
    $notes       = sanitizeInput($input['notes'] ?? '');
    $total_pence = (int)($input['total_pence'] ?? 0);

    if (!$email) { sendResponse(400, ['error' => 'Invalid email']); return; }
    if (empty($items)) { sendResponse(400, ['error' => 'No items selected']); return; }

    $cleanItems = array_filter($items, fn($i) => preg_match('/^[a-z_]{2,40}$/', $i));
    $itemsJson  = json_encode(array_values($cleanItems));
    $orderRef   = 'BH-' . strtoupper(substr(md5(uniqid()), 0, 8));

    $conn = getDbConnection();
    $stmt = $conn->prepare(
        "INSERT INTO orders
            (order_ref, customer_name, customer_email, customer_phone,
             items_json, milk_choice, size, notes, total_pence, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())"
    );
    $stmt->bind_param('ssssssssi', $orderRef, $name, $email, $phone, $itemsJson, $milk, $size, $notes, $total_pence);

    if ($stmt->execute()) {
        sendResponse(201, [
            'message'   => 'Order placed successfully',
            'order_ref' => $orderRef,
            'name'      => $name,
        ]);
    } else {
        sendResponse(500, ['error' => 'Failed to place order']);
    }

    $stmt->close();
    $conn->close();
}

function postReservation(): void {
    $input = json_decode(file_get_contents('php://input'), true);

    $required = ['name', 'email', 'phone', 'date', 'time', 'guests'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            sendResponse(400, ['error' => "Missing required field: $field"]);
            return;
        }
    }

    $name   = sanitizeInput($input['name']);
    $email  = filter_var($input['email'], FILTER_VALIDATE_EMAIL);
    $phone  = sanitizeInput($input['phone']);
    $date   = sanitizeInput($input['date']);
    $time   = sanitizeInput($input['time']);
    $guests = (int)$input['guests'];
    $notes  = sanitizeInput($input['notes'] ?? '');

    if (!$email) { sendResponse(400, ['error' => 'Invalid email']); return; }
    if (!in_array($time, VALID_TIMES)) { sendResponse(400, ['error' => 'Invalid time slot']); return; }
    if ($guests < 1 || $guests > 20) { sendResponse(400, ['error' => 'Invalid guest count']); return; }

    $resRef = 'RES-' . strtoupper(substr(md5(uniqid()), 0, 6));

    $conn = getDbConnection();
    $stmt = $conn->prepare(
        "INSERT INTO reservations
            (res_ref, customer_name, customer_email, customer_phone,
             reservation_date, reservation_time, guests, notes, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', NOW())"
    );
    $stmt->bind_param('ssssssis', $resRef, $name, $email, $phone, $date, $time, $guests, $notes);

    if ($stmt->execute()) {
        sendResponse(201, [
            'message' => 'Reservation confirmed',
            'res_ref' => $resRef,
            'name'    => $name,
            'date'    => $date,
            'time'    => $time,
            'guests'  => $guests,
        ]);
    } else {
        sendResponse(500, ['error' => 'Failed to create reservation']);
    }

    $stmt->close();
    $conn->close();
}

// ─── Utility ───────────────────────────────────────────────────────────────
function sendResponse(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}
?>
