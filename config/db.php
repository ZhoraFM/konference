<?php
declare(strict_types=1);

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dbDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database';
    if (!is_dir($dbDir)) {
        mkdir($dbDir, 0775, true);
    }

    $dbPath = $dbDir . DIRECTORY_SEPARATOR . 'konferencii.sqlite';
    $schemaPath = $dbDir . DIRECTORY_SEPARATOR . 'schema.sql';
    $needInit = !file_exists($dbPath) || filesize($dbPath) === 0;

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('PRAGMA foreign_keys = ON;');

    if ($needInit && file_exists($schemaPath)) {
        $sql = file_get_contents($schemaPath);
        if ($sql !== false) {
            $pdo->exec($sql);
        }
    }

    // Преобразование начальных паролей INIT_PASSWORD:... в реальные хеши password_hash()
    $stmt = $pdo->query("SELECT id, password FROM user WHERE password LIKE 'INIT_PASSWORD:%'");
    $rows = $stmt->fetchAll();
    if (!empty($rows)) {
        $updateStmt = $pdo->prepare('UPDATE user SET password = :hash WHERE id = :id');
        foreach ($rows as $row) {
            $plainPassword = substr($row['password'], strlen('INIT_PASSWORD:'));
            $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
            $updateStmt->execute([
                ':hash' => $hash,
                ':id' => $row['id'],
            ]);
        }
    }

    return $pdo;
}
