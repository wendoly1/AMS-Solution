<?php
require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/translation.php';
admin_require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
admin_verify_csrf();
header('Content-Type: application/json; charset=utf-8');
try {
    $missing = admin_missing_translations();
    if (!$missing) { echo json_encode(['done' => true]); exit; }
    $key = $missing[0];
    $storage = ''; $source = ''; $target = ''; $rows = null;
    if (preg_match('/^(content\.(?:services|team)|stats\.items)\[(\d+)\]\.([a-z_]+)(?:\[(\d+)\])?$/', $key, $m)) {
        $storage = $m[1]; $index = (int) $m[2]; $field = $m[3];
        $fallback = $storage === 'content.services' ? default_services() : ($storage === 'content.team' ? default_team() : json_decode(admin_content_sections()['home']['fields']['stats.items'][1], true));
        $raw = site_setting($storage, '');
        $rows = $raw !== '' ? json_decode($raw, true) : $fallback;
        if (!is_array($rows) || !isset($rows[$index])) throw new RuntimeException('No se pudo leer el contenido pendiente.');
        $target = $field . '_en';
        $source = isset($m[4]) ? ($rows[$index][$field][(int) $m[4]] ?? '') : ($rows[$index][$field] ?? '');
    } else {
        $target = $key . '_en'; $storage = $target;
        foreach (admin_content_sections() as $section) {
            if (isset($section['fields'][$key])) { $source = site_setting($key, $section['fields'][$key][1]); break; }
        }
        if ($source === '') $source = site_setting($key, '');
    }
    if (!is_string($source) || trim($source) === '') throw new RuntimeException('No se pudo leer el texto pendiente.');
    $translation = admin_translate_text($source);
    if ($translation === null) throw new RuntimeException('No se pudo conectar con el traductor o se alcanzó su límite gratuito. Vuelve a intentarlo más tarde.');
    if ($rows !== null) {
        if (isset($m[4])) $rows[$index][$target][(int) $m[4]] = $translation;
        else $rows[$index][$target] = $translation;
        $value = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    } else $value = $translation;
    // No reemplazar cambios guardados por otro editor durante la llamada externa.
    $pdo->beginTransaction();
    $read = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ? FOR UPDATE');
    $read->execute([$storage]); $current = $read->fetchColumn();
    $expected = site_setting($storage, '');
    if (($current === false ? '' : $current) !== $expected) throw new RuntimeException('El contenido cambió durante la traducción. Inténtalo de nuevo.');
    if ($rows === null) {
        $check = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ? FOR UPDATE');
        $check->execute([$key]); $currentSource = $check->fetchColumn();
        if ($currentSource !== false && $currentSource !== $source) throw new RuntimeException('El contenido cambió durante la traducción. Inténtalo de nuevo.');
    }
    $write = $pdo->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $write->execute([$storage, $value]);
    $pdo->commit();
    echo json_encode(['done' => false, 'remaining' => count($missing) - 1]);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    error_log('Error de traducción pendiente: ' . $error->getMessage());
    echo json_encode(['error' => $error instanceof RuntimeException && !$error instanceof PDOException ? $error->getMessage() : 'No se pudo guardar la traducción. Inténtalo de nuevo.']);
}
