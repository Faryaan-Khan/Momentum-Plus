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

$conn->real_connect(
    getenv('DB_HOST') ?: 'localhost',
    getenv('DB_USER') ?: 'root',
    getenv('DB_PASSWORD') ?: '',
    getenv('DB_NAME') ?: 'momentum_db',
    (int) (getenv('DB_PORT') ?: ini_get('mysqli.default_port')),
    null,
    $flags
);
