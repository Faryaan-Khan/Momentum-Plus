<?php
// Defaults match XAMPP. The live site sets these as environment variables.
$conn = mysqli_init();
$flags = 0;

// Path to a CA file. Hosted databases need an encrypted connection.
if ($ca = getenv('DB_SSL_CA')) {
    $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
    $conn->ssl_set(null, null, $ca, null, null);
    $flags = MYSQLI_CLIENT_SSL;
}

try {
    $conn->real_connect(
        getenv('DB_HOST') ?: 'localhost',
        getenv('DB_USER') ?: 'root',
        getenv('DB_PASSWORD') ?: '',
        getenv('DB_NAME') ?: 'momentum_v2',
        (int) (getenv('DB_PORT') ?: ini_get('mysqli.default_port')),
        null,
        $flags
    );
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $problem) {
    error_log('No database: ' . $problem->getMessage());
    http_response_code(503);
    header('Retry-After: 30');
    exit('Momentum+ cannot reach its database right now. Please try again in a minute.');
}
