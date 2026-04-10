<?php
session_start();
require_once 'config.php';

// ─── Collect & sanitise ────────────────────────────────────────────────────
$name   = sanitizeInput($_POST['name']   ?? '');
$email  = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$phone  = sanitizeInput($_POST['phone']  ?? '');
$date   = sanitizeInput($_POST['date']   ?? '');
$time   = sanitizeInput($_POST['time']   ?? '');
$guests = (int)($_POST['guests'] ?? 0);
$notes  = sanitizeInput($_POST['notes']  ?? '');

// ─── Validation ────────────────────────────────────────────────────────────
if (empty($name) || !$email || empty($phone) || empty($date) || empty($time) || $guests < 1) {
    die(errorPage('❌ Please fill in all required fields.', 'reservation.html'));
}

// Validate date is today or future
$reservationDate = DateTime::createFromFormat('Y-m-d', $date);
if (!$reservationDate || $reservationDate < new DateTime('today')) {
    die(errorPage('❌ Please select a valid future date.', 'reservation.html'));
}

// Validate time slot
if (!in_array($time, VALID_TIMES)) {
    die(errorPage('❌ Please select a valid time slot.', 'reservation.html'));
}

if ($guests < 1 || $guests > 20) {
    die(errorPage('❌ Guest count must be between 1 and 20.', 'reservation.html'));
}

// ─── Generate reservation reference ───────────────────────────────────────
$resRef = 'RES-' . strtoupper(substr(md5(uniqid()), 0, 6));

// ─── Database insert ───────────────────────────────────────────────────────
try {
    $mysqli = getDbConnection();

    $stmt = $mysqli->prepare(
        "INSERT INTO reservations
            (res_ref, customer_name, customer_email, customer_phone,
             reservation_date, reservation_time, guests, notes, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', NOW())"
    );
    $stmt->bind_param(
        'ssssssis',
        $resRef, $name, $email, $phone,
        $date, $time, $guests, $notes
    );

    if ($stmt->execute()) {
        $_SESSION['res_ref']   = $resRef;
        $_SESSION['res_name']  = $name;
        $_SESSION['res_email'] = $email;
        $_SESSION['res_date']  = $date;
        $_SESSION['res_time']  = $time;
        $_SESSION['res_guests']= $guests;
        include 'thankyou.html';
    } else {
        throw new Exception('Reservation insert failed');
    }

    $stmt->close();
    $mysqli->close();

} catch (Exception $e) {
    error_log('[BrewHaven] Reservation error: ' . $e->getMessage());
    die(errorPage(
        DEBUG_MODE ? '❌ Error: ' . $e->getMessage() : '❌ Could not complete your reservation. Please try again.',
        'reservation.html'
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
