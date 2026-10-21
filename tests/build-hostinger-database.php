<?php
// Genera el SQL instalable a partir del esquema y los valores públicos del proyecto.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
chdir(dirname(__DIR__));
require 'includes/content.php';
$bootstrap = file_get_contents('admin/bootstrap.php');
$start = strpos($bootstrap, 'function admin_content_sections(): array');
if ($start === false) throw new RuntimeException('No se encontraron las definiciones del panel.');
eval(substr($bootstrap, $start));

$sql = "-- AMS Legal Solutions: estructura completa para la base seleccionada en phpMyAdmin.\n";
$sql .= "-- No crea otra base, no borra tablas, no reemplaza datos ni crea usuarios de acceso.\n";
$sql .= "-- Incluye los textos públicos iniciales únicamente cuando no existen.\n\nSET NAMES utf8mb4;\n\n";
$tables = [];
foreach (['database.sql', 'database-editor.sql', 'database-auth.sql'] as $file) {
    preg_match_all('/CREATE TABLE IF NOT EXISTS\s+(\w+)\s*\([\s\S]*?;/i', file_get_contents($file), $matches, PREG_SET_ORDER);
    foreach ($matches as $match) {
        if (isset($tables[$match[1]])) continue;
        $tables[$match[1]] = true;
        $sql .= $match[0] . "\n\n";
    }
}
if (count($tables) !== 7) throw new RuntimeException('El número de tablas no corresponde al proyecto.');

$sql .= "-- Actualiza las columnas faltantes sin cambiar filas existentes.\n";
foreach ([
    ['contactos', 'area', 'ALTER TABLE contactos ADD COLUMN area VARCHAR(100) NULL AFTER telefono'],
    ['admin_users', 'email', 'ALTER TABLE admin_users ADD COLUMN email VARCHAR(190) NULL'],
    ['admin_users', 'auth_version', 'ALTER TABLE admin_users ADD COLUMN auth_version INT UNSIGNED NOT NULL DEFAULT 1'],
] as [$table, $column, $alter]) {
    $sql .= "SET @ams_schema_sql = IF(\n";
    $sql .= "    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table' AND COLUMN_NAME = '$column') = 0,\n";
    $sql .= "    '$alter', 'SELECT 1 AS columna_ya_existente'\n);\n";
    $sql .= "PREPARE ams_schema_statement FROM @ams_schema_sql;\nEXECUTE ams_schema_statement;\nDEALLOCATE PREPARE ams_schema_statement;\n\n";
}
$sql .= "SET @ams_schema_sql = IF(\n";
$sql .= "    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_users' AND INDEX_NAME = 'admin_email_unique') = 0,\n";
$sql .= "    'ALTER TABLE admin_users ADD UNIQUE INDEX admin_email_unique (email)', 'SELECT 1 AS indice_ya_existente'\n);\n";
$sql .= "PREPARE ams_schema_statement FROM @ams_schema_sql;\nEXECUTE ams_schema_statement;\nDEALLOCATE PREPARE ams_schema_statement;\n\n";

$defaults = [];
foreach (admin_content_sections() as $section) foreach ($section['fields'] as $key => $definition) $defaults[$key] = $definition[1];
// Recupera exactamente los respaldos actuales, incluidos logo y presentaciones.
foreach (['includes/header.php', 'index.php', 'sobre_la_firma.php', 'servicios.php', 'equipo.php'] as $file) {
    preg_match_all("/(?:site_setting|site_media)\('([^']+)', '((?:\\\\.|[^'\\\\])*)'\)/u", file_get_contents($file), $matches, PREG_SET_ORDER);
    foreach ($matches as $match) {
        if (!array_key_exists($match[1], $defaults)) $defaults[$match[1]] = str_replace(["\\'", '\\\\'], ["'", '\\'], $match[2]);
    }
}
$defaults['content.services'] = json_encode(default_services(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$defaults['content.team'] = json_encode(default_team(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$sql .= "-- Textos e imágenes iniciales del sitio, sin sobrescribir contenido del hosting.\n";
$sql .= "-- Los valores UTF-8 usan hexadecimales para funcionar con cualquier modo de comillas SQL.\n";
foreach ($defaults as $key => $value) {
    if (!preg_match('/^[a-z0-9_.]+$/D', $key)) throw new RuntimeException('Clave de contenido inválida.');
    $literal = $value === '' ? "''" : 'CONVERT(0x' . bin2hex($value) . ' USING utf8mb4)';
    $sql .= "INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES ('$key', $literal);\n";
}
$sql .= "\n-- Crea el primer administrador desde /admin/setup.php con tu clave privada de instalación.\n";
file_put_contents('ams-base-completa-hostinger.sql', $sql);
echo 'SQL completo generado: ' . count($tables) . ' tablas y ' . count($defaults) . " valores públicos iniciales.\n";
