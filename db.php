<?php
$host = 'localhost';
$dbname = 'webproje';
$username = 'root';
$password = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Veritabanı Hatası: " . $e->getMessage());
}

class DbSessionHandler implements SessionHandlerInterface {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function open($savePath, $sessionName): bool { return true; }
    public function close(): bool { return true; }

    public function read($id): string {
        $stmt = $this->pdo->prepare("SELECT data FROM sessions WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['data'] : '';
    }

    public function write($id, $data): bool {
        $access = time();
        $stmt = $this->pdo->prepare("REPLACE INTO sessions (id, access, data) VALUES (:id, :access, :data)");
        return $stmt->execute(['id' => $id, 'access' => $access, 'data' => $data]);
    }

    public function destroy($id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function gc($max_lifetime): int {
        $old = time() - $max_lifetime;
        $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE access < :old");
        $stmt->execute(['old' => $old]);
        return $stmt->rowCount();
    }
}

$handler = new DbSessionHandler($pdo);
session_set_save_handler($handler, true);
session_start();
?>