<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
chdir(dirname(__DIR__));
$_SERVER['HTTP_HOST'] = 'localhost'; putenv('AMS_ENV=local');
require 'includes/database.php';
if (!$pdo instanceof PDO || !in_array($database['host'], ['localhost', '127.0.0.1'], true)) throw new RuntimeException('Se requiere MySQL local.');
$server = $pdo;
$sql = preg_replace('/^\s*--[^\r\n]*/m', '', file_get_contents('ams-base-completa-hostinger.sql'));
$checks = 0;
function check_schema(bool $value, string $message): void { global $checks; if (!$value) throw new RuntimeException($message); $checks++; }
function import_schema(PDO $db, string $sql): void {
    foreach (explode(';', $sql) as $statement) {
        if (trim($statement) === '') continue;
        $query = $db->query($statement);
        do { if ($query->columnCount() > 0) $query->fetchAll(); } while ($query->nextRowset());
        $query->closeCursor();
    }
}
foreach (['fresh', 'legacy'] as $scenario) {
    $name = 'ams_schema_test_' . bin2hex(random_bytes(6)); $created = false;
    try {
        $server->exec('CREATE DATABASE `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); $created = true;
        $db = new PDO('mysql:host=' . $database['host'] . ';port=' . ($database['port'] ?: '3306') . ';dbname=' . $name . ';charset=utf8mb4', $database['user'], $database['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        if ($scenario === 'legacy') {
            $db->exec('CREATE TABLE contactos (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(150), email VARCHAR(150), telefono VARCHAR(30), consulta TEXT, creado_en DATETIME)');
            $db->prepare('INSERT INTO contactos (nombre,email,telefono,consulta,creado_en) VALUES (?,?,?,?,?)')->execute(['Cliente conservado', 'test@example.com', '9999', 'Consulta existente', '2026-01-01 12:00:00']);
            $db->exec('CREATE TABLE admin_users (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,username VARCHAR(80) UNIQUE,password_hash VARCHAR(255),created_at DATETIME DEFAULT CURRENT_TIMESTAMP,last_login_at DATETIME NULL)');
            $db->prepare('INSERT INTO admin_users (username,password_hash) VALUES (?,?)')->execute(['existente','hash-conservado-para-prueba']);
            $db->exec('CREATE TABLE site_settings (setting_key VARCHAR(120) PRIMARY KEY,setting_value LONGTEXT,updated_at DATETIME DEFAULT CURRENT_TIMESTAMP)');
            $db->prepare('INSERT INTO site_settings (setting_key,setting_value) VALUES (?,?)')->execute(['site.name','Firma personalizada del hosting']);
            $db->prepare('INSERT INTO site_settings (setting_key,setting_value) VALUES (?,?)')->execute(['content.team','[]']);
        }
        import_schema($db, $sql);
        check_schema(count($db->query('SHOW TABLES')->fetchAll()) === 7, 'Deben existir siete tablas.');
        check_schema(in_array('area', $db->query('SHOW COLUMNS FROM contactos')->fetchAll(PDO::FETCH_COLUMN), true), 'Falta area en contactos.');
        $columns = $db->query('SHOW COLUMNS FROM admin_users')->fetchAll(PDO::FETCH_COLUMN);
        check_schema(in_array('email', $columns, true) && in_array('auth_version', $columns, true), 'Faltan columnas de acceso.');
        check_schema((bool)$db->query("SHOW INDEX FROM admin_users WHERE Key_name='admin_email_unique'")->fetch(), 'Falta índice de correo único.');
        check_schema((int)$db->query('SELECT COUNT(*) FROM site_settings')->fetchColumn() >= 60, 'Falta contenido inicial.');
        $settings = $db->query('SELECT setting_key,setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        check_schema(count(json_decode($settings['content.services'], true)) === 6, 'Faltan áreas iniciales.');
        check_schema(str_contains($settings['home.hero_title'], 'más importantes'), 'Se perdió la codificación UTF-8.');
        if ($scenario === 'legacy') {
            check_schema($db->query('SELECT nombre FROM contactos')->fetchColumn() === 'Cliente conservado', 'Cambió un contacto existente.');
            check_schema($db->query('SELECT password_hash FROM admin_users')->fetchColumn() === 'hash-conservado-para-prueba', 'Cambió una contraseña existente.');
            check_schema($settings['site.name'] === 'Firma personalizada del hosting' && $settings['content.team'] === '[]', 'Se reemplazó contenido del hosting.');
        } else {
            check_schema((int)$db->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() === 0, 'No se deben crear usuarios con contraseña predeterminada.');
            check_schema(count(json_decode($settings['content.team'], true)) === 3, 'Faltan perfiles iniciales.');
        }
        $db->prepare('UPDATE site_settings SET setting_value=? WHERE setting_key=?')->execute(['Texto editado por cliente','site.footer_description']);
        import_schema($db, $sql);
        check_schema($db->query("SELECT setting_value FROM site_settings WHERE setting_key='site.footer_description'")->fetchColumn() === 'Texto editado por cliente', 'Reimportar reemplazó contenido.');
        check_schema(count($db->query('SHOW TABLES')->fetchAll()) === 7, 'Reimportar duplicó tablas.');
    } finally {
        if ($created && preg_match('/^ams_schema_test_[a-f0-9]{12}$/D', $name)) $server->exec('DROP DATABASE `' . $name . '`');
    }
}
echo "OK: $checks comprobaciones; base nueva, contactos antiguos, columnas faltantes y reimportación sin pérdida de datos.\n";
