<?php
/**
 * BrewHaven Coffee — Configuration File
 *
 * DB credentials are fetched from AWS SSM Parameter Store at runtime.
 * No passwords hardcoded here — same approach as Aviz Academy.
 *
 * SSM Parameters required:
 *   /brewhaven/db/host      → RDS endpoint
 *   /brewhaven/db/username  → DB user
 *   /brewhaven/db/password  → DB password (SecureString)
 *   /brewhaven/db/name      → DB name
 *
 * Local dev: copy .env.example → .env and fill in values.
 */

require_once __DIR__ . '/vendor/autoload.php';

// ─── Application Settings ──────────────────────────────────────────────────
define('APP_NAME',    'BrewHaven Coffee');
define('APP_VERSION', '1.0');
define('DEBUG_MODE',  false);

// ─── AWS Region ────────────────────────────────────────────────────────────
define('AWS_REGION', 'ap-south-1');

// ─── SSM Parameter Paths ───────────────────────────────────────────────────
define('SSM_PARAMS', [
    'host'     => '/brewhaven/db/host',
    'username' => '/brewhaven/db/username',
    'password' => '/brewhaven/db/password',
    'dbname'   => '/brewhaven/db/name',
]);

// ─── CloudFront / CDN ──────────────────────────────────────────────────────
define('CDN_DOMAIN', 'd1c9a1gsc59qdh.cloudfront.net');
define('S3_BUCKET',  'your-brewhaven-assets');

// ─── Security ──────────────────────────────────────────────────────────────
define('ENABLE_CSRF_PROTECTION', true);
define('SESSION_TIMEOUT', 3600);

// ─── Valid Options ─────────────────────────────────────────────────────────
define('VALID_SIZES',       ['small', 'medium', 'large']);
define('VALID_MILK',        ['whole', 'skimmed', 'oat', 'almond', 'soy', 'none']);
define('VALID_CATEGORIES',  ['espresso', 'filter', 'cold', 'tea', 'food']);
define('VALID_TIMES',       ['08:00','09:00','10:00','11:00','12:00','13:00',
                              '14:00','15:00','16:00','17:00','18:00','19:00','20:00']);

// ─── Error Reporting ───────────────────────────────────────────────────────
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ══════════════════════════════════════════════════════════════════════════
//  CORE FUNCTIONS — same pattern as Aviz Academy
// ══════════════════════════════════════════════════════════════════════════

/**
 * Fetch DB credentials from AWS SSM (production) or .env (local dev).
 * Cached in static variable — SSM called only once per PHP process.
 */
function getDbCredentials(): array {
    static $creds = null;

    if ($creds !== null) return $creds;

    // ── LOCAL DEV: .env file ───────────────────────────────────────────────
    if (file_exists(__DIR__ . '/.env')) {
        if (class_exists('\Dotenv\Dotenv')) {
            \Dotenv\Dotenv::createImmutable(__DIR__)->load();
        }
        $creds = [
            'host'     => $_ENV['DB_HOST']     ?? getenv('DB_HOST')     ?? '',
            'username' => $_ENV['DB_USERNAME']  ?? getenv('DB_USERNAME') ?? '',
            'password' => $_ENV['DB_PASSWORD']  ?? getenv('DB_PASSWORD') ?? '',
            'dbname'   => $_ENV['DB_NAME']      ?? getenv('DB_NAME')     ?? '',
        ];
        return $creds;
    }

    // ── PRODUCTION: AWS SSM Parameter Store ───────────────────────────────
    if (!class_exists('\Aws\Ssm\SsmClient')) {
        die('AWS SDK not found. Run: composer require aws/aws-sdk-php');
    }

    try {
        $ssm = new \Aws\Ssm\SsmClient([
            'region'  => AWS_REGION,
            'version' => 'latest',
        ]);

        $result = $ssm->getParameters([
            'Names'          => array_values(SSM_PARAMS),
            'WithDecryption' => true,
        ]);

        $map = [];
        foreach ($result['Parameters'] as $p) {
            $map[$p['Name']] = $p['Value'];
        }

        $missing = array_diff(array_values(SSM_PARAMS), array_keys($map));
        if (!empty($missing)) {
            $msg = 'Missing SSM parameters: ' . implode(', ', $missing);
            error_log('[BrewHaven] ' . $msg);
            die(DEBUG_MODE ? $msg : 'Configuration error. Please try again later.');
        }

        $creds = [
            'host'     => $map[SSM_PARAMS['host']],
            'username' => $map[SSM_PARAMS['username']],
            'password' => $map[SSM_PARAMS['password']],
            'dbname'   => $map[SSM_PARAMS['dbname']],
        ];

    } catch (\Aws\Exception\AwsException $e) {
        error_log('[BrewHaven] SSM fetch failed: ' . $e->getMessage());
        die(DEBUG_MODE
            ? 'SSM error: ' . $e->getMessage()
            : 'Configuration error. Please try again later.'
        );
    }

    return $creds;
}

/**
 * Returns an open MySQLi connection using SSM credentials.
 */
function getDbConnection(): mysqli {
    $c = getDbCredentials();

    $mysqli = new mysqli($c['host'], $c['username'], $c['password'], $c['dbname']);

    if ($mysqli->connect_errno) {
        error_log('[BrewHaven] DB connect error: ' . $mysqli->connect_error);
        die(DEBUG_MODE
            ? 'Database connection failed: ' . $mysqli->connect_error
            : 'Database connection failed. Please try again later.'
        );
    }

    $mysqli->set_charset('utf8mb4');
    return $mysqli;
}

/**
 * Sanitize user input — same as Aviz.
 */
function sanitizeInput($data): string {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Generate CSRF token.
 */
function generateCSRFToken(): string {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token.
 */
function verifyCSRFToken($token): bool {
    return isset($_SESSION['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Return a CloudFront URL for an asset path.
 */
function assetUrl(string $path): string {
    return 'https://' . CDN_DOMAIN . '/' . ltrim($path, '/');
}

/**
 * Format price from pence/cents to display string.
 */
function formatPrice(int $pence): string {
    return '£' . number_format($pence / 100, 2);
}
?>
