<?php
// Keeps logins in the database. Render deletes the server's own files on every restart,
// which would log everyone out.
require_once __DIR__ . '/db.php';

class DatabaseSessions implements SessionHandlerInterface, SessionIdInterface, SessionUpdateTimestampHandlerInterface
{
    // A login ends after this many seconds without a visit
    const LIFETIME = 30 * 24 * 3600;

    private int $lastSeen = 0;

    public function __construct(private mysqli $conn) {}

    // Only a hash is stored, so a leaked table cannot be used to log in
    private function key(string $id): string
    {
        return hash('sha256', $id);
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string
    {
        $row = $this->conn->execute_query('SELECT Data, LastSeen FROM Sessions WHERE SessionID = ? AND LastSeen > ?', [$this->key($id), time() - self::LIFETIME])->fetch_row();
        $this->lastSeen = $row[1] ?? 0;
        return $row[0] ?? '';
    }

    public function write(string $id, string $data): bool
    {
        // Visitors who are not logged in have nothing worth keeping
        if ($data === '') {
            return $this->destroy($id);
        }
        return $this->conn->execute_query('INSERT INTO Sessions (SessionID, Data, LastSeen) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE Data = VALUES(Data), LastSeen = VALUES(LastSeen)', [$this->key($id), $data, time()]);
    }

    // Newer versions of PHP ask for this
    public function create_sid(): string
    {
        return session_create_id();
    }

    // Only an ID that was given out here counts, so nobody can plant one
    public function validateId(string $id): bool
    {
        return $this->read($id) !== '';
    }

    // The last visit was noted over an hour ago
    public function due(): bool
    {
        return time() - $this->lastSeen >= 3600;
    }

    // Nothing changed. An update cannot bring back a login that ended while this page was loading, and once an hour is enough
    public function updateTimestamp(string $id, string $data): bool
    {
        return $data === '' || !$this->due() || $this->conn->execute_query('UPDATE Sessions SET LastSeen = ? WHERE SessionID = ?', [time(), $this->key($id)]);
    }

    public function destroy(string $id): bool
    {
        return $this->conn->execute_query('DELETE FROM Sessions WHERE SessionID = ?', [$this->key($id)]);
    }

    public function gc(int $lifetime): int|false
    {
        $this->conn->execute_query('DELETE FROM Sessions WHERE LastSeen <= ?', [time() - self::LIFETIME]);
        $gone = $this->conn->affected_rows;
        $this->conn->execute_query('DELETE FROM Tries WHERE Ends <= ?', [time()]);
        $this->conn->execute_query('DELETE FROM EmailLinks WHERE Ends <= ?', [time()]);
        return $gone;
    }
}

// Behind Render's proxy the site itself only sees http
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => ini_get('session.cookie_secure') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || !empty($_SERVER['HTTPS'])]);
ini_set('session.use_strict_mode', 1);
$sessions = new DatabaseSessions($conn);
session_set_save_handler($sessions, true);
session_start();

// Keeps the login after the browser closes, unless "Remember me" was off
function keepLogin() {
    if (!empty($_SESSION['remember'])) {
        $cookie = session_get_cookie_params();
        unset($cookie['lifetime']);
        setcookie(session_name(), session_id(), ['expires' => time() + DatabaseSessions::LIFETIME] + $cookie);
    }
}
// Every visit starts the 30 days again, here and in the database
if ($sessions->due()) {
    keepLogin();
}
