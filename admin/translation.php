<?php
// Traduce contenido público al guardar; nunca se envían consultas ni credenciales.
function admin_translate_text(string $text): ?string
{
    if (trim($text) === '') return '';
    $parts = preg_split('/(\R+|(?<=[.!?])\s+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) return null;
    $result = '';
    foreach ($parts as $part) {
        if (trim($part) === '') { $result .= $part; continue; }
        // La API acepta segmentos de hasta 500 bytes.
        $chunks = preg_split('/(?<=\s)/u', $part, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($chunks)) return null;
        $batch = '';
        foreach ($chunks as $chunk) {
            if (strlen($chunk) > 450) return null;
            if (strlen($batch . $chunk) > 450) {
                $translated = admin_translate_segment($batch);
                if ($translated === null) return null;
                $result .= $translated . ' ';
                $batch = '';
            }
            $batch .= $chunk;
        }
        if ($batch !== '') {
            $translated = admin_translate_segment($batch);
            if ($translated === null) return null;
            $result .= $translated;
        }
    }
    return $result;
}

function admin_translate_segment(string $text): ?string
{
    if (isset($GLOBALS['admin_translation_callback'])) return ($GLOBALS['admin_translation_callback'])($text);
    if (!function_exists('curl_init')) return null;
    $url = 'https://api.mymemory.translated.net/get?' . http_build_query(['q' => trim($text), 'langpair' => 'es|en']);
    $curl = curl_init($url);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($response === false || $status !== 200) return null;
    $data = json_decode($response, true);
    if (($data['responseStatus'] ?? null) !== 200 || !is_string($data['responseData']['translatedText'] ?? null)) return null;
    $translated = trim(html_entity_decode($data['responseData']['translatedText'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    return $translated !== '' ? $translated : null;
}

function admin_translate_changes(array &$changes): bool
{
    $failed = false;
    $translate = static function ($source, &$target) use (&$failed): void {
        if (!is_string($source) || trim($source) === '' || (is_string($target) && trim($target) !== '')) return;
        if ($failed) return;
        $value = admin_translate_text($source);
        if ($value === null) $failed = true;
        else $target = $value;
    };
    foreach ($changes as $key => &$target) {
        if (str_ends_with($key, '_en')) {
            $source = substr($key, 0, -3);
            if (isset($changes[$source])) $translate($changes[$source], $target);
        }
    }
    unset($target);
    foreach (['stats.items', 'content.services', 'content.team'] as $key) {
        if (!isset($changes[$key])) continue;
        $rows = json_decode($changes[$key], true);
        if (!is_array($rows)) continue;
        $fields = $key === 'stats.items' ? ['title'] : ($key === 'content.services' ? ['name', 'summary', 'description', 'services', 'steps'] : ['role', 'area', 'bio', 'studies', 'degrees', 'specialties']);
        foreach ($rows as &$row) {
            foreach ($fields as $field) {
                $source = $row[$field] ?? '';
                $targetKey = $field . '_en';
                if (is_array($source)) {
                    if (!empty($row[$targetKey])) continue;
                    $translated = [];
                    foreach ($source as $line) {
                        $value = '';
                        $translate($line, $value);
                        if ($value === '' && trim((string) $line) !== '') { $translated = []; break; }
                        $translated[] = $value;
                    }
                    $row[$targetKey] = $translated;
                } else {
                    if (!isset($row[$targetKey])) $row[$targetKey] = '';
                    $translate($source, $row[$targetKey]);
                }
            }
        }
        unset($row);
        $changes[$key] = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
    return !$failed;
}
