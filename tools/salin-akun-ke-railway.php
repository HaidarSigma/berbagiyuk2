<?php

declare(strict_types=1);

/*
 * One-time helper: copy local Laravel users into an empty Railway users table.
 * It deliberately refuses to run if the destination already has users.
 */

$root = dirname(__DIR__);
$envFile = $root . '/.env';
$envValues = [];
if (!is_file($envFile)) {
    fwrite(STDERR, "Gagal: file .env tidak ditemukan di folder proyek.\n");
    exit(1);
}
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
        continue;
    }
    list($key, $value) = explode('=', $line, 2);
    $value = trim($value);
    if (strlen($value) >= 2 && (($value[0] === '"' && substr($value, -1) === '"') || ($value[0] === "'" && substr($value, -1) === "'"))) {
        $value = substr($value, 1, -1);
    }
    $envValues[trim($key)] = $value;
}

function envValue(string $key, ?string $default = null): ?string
{
    global $envValues;
    return $envValues[$key] ?? $default;
}

function connectMysql(string $host, string $port, string $database, string $username, string $password): PDO
{
    return new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
}

try {
    $local = connectMysql(
        envValue('DB_HOST', '127.0.0.1'),
        envValue('DB_PORT', '3306'),
        envValue('DB_DATABASE', 'berbagiyuk'),
        envValue('DB_USERNAME', 'root'),
        envValue('DB_PASSWORD', '')
    );

    $localRows = $local->query('SELECT * FROM `users`')->fetchAll();
    if ($localRows === []) {
        throw new RuntimeException('Tabel users lokal kosong; tidak ada akun yang disalin.');
    }

    fwrite(STDOUT, "Akun lokal ditemukan: " . count($localRows) . PHP_EOL);
    fwrite(STDOUT, 'Port tunnel Railway (lihat baris Port di terminal tunnel): ');
    $remotePort = trim((string) fgets(STDIN));
    if (!preg_match('/^\d{1,5}$/', $remotePort) || (int) $remotePort < 1 || (int) $remotePort > 65535) {
        throw new RuntimeException('Nomor port tidak valid.');
    }

    fwrite(STDOUT, 'Password MySQL Railway yang tampil di tunnel: ');
    $remotePassword = rtrim((string) fgets(STDIN), "\r\n");
    if ($remotePassword === '') {
        throw new RuntimeException('Password Railway tidak boleh kosong.');
    }

    $railway = connectMysql('127.0.0.1', $remotePort, 'railway', 'root', $remotePassword);
    $existingCount = (int) $railway->query('SELECT COUNT(*) FROM `users`')->fetchColumn();
    if ($existingCount !== 0) {
        throw new RuntimeException("Dibatalkan demi keamanan: tabel users Railway berisi {$existingCount} akun.");
    }

    $sourceColumns = $local->query('SHOW COLUMNS FROM `users`')->fetchAll(PDO::FETCH_COLUMN);
    $targetColumns = $railway->query('SHOW COLUMNS FROM `users`')->fetchAll(PDO::FETCH_COLUMN);
    $columns = array_values(array_intersect($sourceColumns, $targetColumns));
    $columns = array_values(array_filter($columns, static fn (string $column): bool => $column !== 'id'));

    foreach (['name', 'email', 'password'] as $required) {
        if (!in_array($required, $columns, true)) {
            throw new RuntimeException("Kolom wajib '{$required}' tidak cocok antara database lokal dan Railway.");
        }
    }

    $quotedColumns = implode(', ', array_map(static fn (string $column): string => '`' . $column . '`', $columns));
    $placeholders = implode(', ', array_map(static fn (string $column): string => ':' . $column, $columns));
    $insert = $railway->prepare("INSERT INTO `users` ({$quotedColumns}) VALUES ({$placeholders})");

    $railway->beginTransaction();
    foreach ($localRows as $row) {
        $values = [];
        foreach ($columns as $column) {
            $values[':' . $column] = $row[$column] ?? null;
        }
        $insert->execute($values);
    }
    $railway->commit();

    $copiedCount = (int) $railway->query('SELECT COUNT(*) FROM `users`')->fetchColumn();
    fwrite(STDOUT, "Selesai. Akun tersalin ke Railway: {$copiedCount}" . PHP_EOL);
} catch (Throwable $error) {
    if (isset($railway) && $railway->inTransaction()) {
        $railway->rollBack();
    }
    fwrite(STDERR, 'Gagal: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
