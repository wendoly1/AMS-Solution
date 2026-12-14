<?php

function admin_prepare_editor(): void
{
    global $pdo;
    static $prepared = false;
    if ($prepared) return;
    foreach (explode(';', file_get_contents(__DIR__ . '/../database-editor.sql')) as $sql) {
        if (trim($sql) !== '') $pdo->exec($sql);
    }
    $prepared = true;
}

function admin_editable_sections(): array
{
    return ['general', 'home', 'firm', 'services', 'team', 'seo'];
}

function admin_section_keys(string $section): array
{
    $sections = admin_content_sections();
    if ($section === 'services') return ['services.intro_title', 'services.intro_title_en', 'services.intro_text', 'services.intro_text_en', 'content.services'];
    if ($section === 'team') return ['team.intro_title', 'team.intro_title_en', 'team.intro_text', 'team.intro_text_en', 'content.team'];
    $keys = array_keys($sections[$section]['fields'] ?? []);
    return $section === 'general' ? array_merge($keys, ['site.logo', 'site.office_image', 'site.favicon']) : $keys;
}

function admin_image_upload_info(string $field): ?array
{
    $file = $_FILES[$field] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? -1) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name']) || ($file['size'] ?? PHP_INT_MAX) > 5 * 1024 * 1024) {
        throw new RuntimeException('La imagen no pudo subirse o supera los 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $dimensions = getimagesize($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !$dimensions) {
        throw new RuntimeException('Selecciona una imagen JPG, PNG o WebP válida.');
    }
    return [$file, $mime];
}

function admin_editor_image(string $field, string $folder, bool $preview): ?string
{
    if (!$preview) return admin_upload_image($field, $folder);
    $info = admin_image_upload_info($field);
    if (!$info) return null;
    [$file, $mime] = $info;
    $GLOBALS['admin_preview_bytes'] = ($GLOBALS['admin_preview_bytes'] ?? 0) + $file['size'];
    if ($GLOBALS['admin_preview_bytes'] > 15 * 1024 * 1024) {
        throw new RuntimeException('La vista previa admite hasta 15 MB de imágenes a la vez.');
    }
    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file['tmp_name']));
}

// El mismo contrato se valida tanto al publicar como al previsualizar.
function admin_build_changes(string $section, array $post, bool $preview = false): array
{
    if (!in_array($section, admin_editable_sections(), true)) throw new RuntimeException('Sección inválida.');
    $changes = [];
    if (in_array($section, ['general', 'home', 'firm', 'seo'], true)) {
        $definitions = admin_content_sections()[$section]['fields'];
        $submitted = $post['settings'] ?? [];
        foreach ($definitions as $key => $definition) {
            if (str_ends_with($key, '_en') && (!is_array($submitted) || !isset($submitted[$key]))) {
                $changes[$key] = site_setting($key, $definition[1]);
                continue;
            }
            if (!is_array($submitted) || !isset($submitted[$key]) || !is_string($submitted[$key])) {
                throw new RuntimeException('El formulario está incompleto. Recarga la página e intenta nuevamente.');
            }
            $value = trim($submitted[$key]);
            admin_validate_setting($value, $definition);
            $changes[$key] = $value;
        }
        admin_clear_changed_translations($changes);
        if ($section === 'home' && isset($changes['stats.items'])) {
            $changes['stats.items'] = admin_clear_changed_stat_translations($changes['stats.items']);
        }
        if ($section === 'general') {
            foreach (['logo' => 'site.logo', 'office' => 'site.office_image', 'favicon' => 'site.favicon'] as $field => $key) {
                $image = admin_editor_image($field . '_upload', 'branding', $preview);
                if ($image) $changes[$key] = $image;
            }
        }
        return $changes;
    }
    $isTeam = $section === 'team';
    $fields = $isTeam
        ? ['name', 'role', 'area', 'bio', 'phone', 'email', 'studies', 'degrees', 'specialties', 'active', 'order']
        : ['name', 'summary', 'description', 'services', 'steps'];
    $items = admin_validate_items($post[$section] ?? (($post[$section . '_present'] ?? '') === '1' ? [] : null), $fields);
    foreach (['title', 'text'] as $suffix) {
        $field = $section . '_intro_' . $suffix;
        if (!is_string($post[$field] ?? null)) throw new RuntimeException('Falta la presentación de la página.');
        $changes[$section . '.intro_' . $suffix] = trim($post[$field]);
        $englishKey = $section . '.intro_' . $suffix . '_en';
        $changes[$englishKey] = site_setting($englishKey, '');
    }
    $rows = [];
    foreach ($items as $index => $item) {
        $row = ['slug' => $item['slug']];
        foreach ($fields as $field) {
            $row[$field] = (($isTeam && in_array($field, ['specialties', 'specialties_en'], true)) || (!$isTeam && in_array($field, ['services', 'services_en', 'steps', 'steps_en'], true)))
                ? site_lines($item[$field])
                : trim($item[$field]);
        }
        if ($isTeam) {
            if (!is_string($item['image'] ?? null)) throw new RuntimeException('La fotografía del perfil es inválida.');
            $row['image'] = admin_editor_image('team_image_' . $index, 'team', $preview) ?: admin_image_path(trim($item['image']));
        }
        $rows[] = $row;
    }
    admin_clear_changed_translations($changes);
    admin_clear_changed_collection_translations($rows, $section);
    $changes['content.' . $section] = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    return $changes;
}

function admin_clear_changed_translations(array &$changes): void
{
    $sections = admin_content_sections();
    foreach ($changes as $targetKey => $translatedValue) {
        if (!str_ends_with($targetKey, '_en') || !is_string($translatedValue)) continue;
        $sourceKey = substr($targetKey, 0, -3);
        if (!array_key_exists($sourceKey, $changes) || !is_string($changes[$sourceKey])) continue;

        $sourceDefinition = null;
        foreach ($sections as $section) {
            if (isset($section['fields'][$sourceKey])) $sourceDefinition = $section['fields'][$sourceKey];
        }
        $previousSource = site_setting($sourceKey, $sourceDefinition[1] ?? '');
        if ($changes[$sourceKey] !== $previousSource) $changes[$targetKey] = '';
        elseif ($changes[$sourceKey] === '') $changes[$targetKey] = '';
    }

    foreach (['services', 'team'] as $kind) {
        foreach (['title', 'text'] as $suffix) {
            $sourceKey = $kind . '.intro_' . $suffix;
            $targetKey = $sourceKey . '_en';
            if (!array_key_exists($sourceKey, $changes)) continue;
            $previousSource = site_setting($sourceKey, '');
            if ($changes[$sourceKey] !== $previousSource || $changes[$sourceKey] === '') $changes[$targetKey] = '';
        }
    }
}

function admin_clear_changed_stat_translations(string $json): string
{
    $items = json_decode($json, true);
    if (!is_array($items) || $items !== array_values($items)) {
        throw new RuntimeException('Las cifras deben conservar el formato JSON de la lista.');
    }
    $default = admin_content_sections()['home']['fields']['stats.items'][1] ?? '[]';
    $previousItems = json_decode(site_setting('stats.items', $default), true);
    $previousByOrder = [];
    foreach (is_array($previousItems) ? $previousItems : [] as $previousItem) {
        if (is_array($previousItem)) $previousByOrder[(string) ($previousItem['order'] ?? '')] = $previousItem;
    }

    foreach ($items as $index => $item) {
        if (!is_array($item) || !is_string($item['title'] ?? null)) {
            throw new RuntimeException('Cada cifra debe incluir su título en español.');
        }
        $order = (string) ($item['order'] ?? '');
        $previous = $previousByOrder[$order] ?? [];
        if (trim($item['title']) === '' || $item['title'] !== ($previous['title'] ?? null)) {
            $items[$index]['title_en'] = '';
        } else {
            $items[$index]['title_en'] = $previous['title_en'] ?? '';
        }
    }

    return json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

function admin_clear_changed_collection_translations(array &$rows, string $kind): void
{
    $raw = site_setting('content.' . $kind, '');
    $previousRows = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($previousRows)) $previousRows = $kind === 'services' ? default_services() : default_team();
    $previousBySlug = [];
    foreach ($previousRows as $previousRow) {
        if (is_array($previousRow) && is_string($previousRow['slug'] ?? null)) {
            $previousBySlug[$previousRow['slug']] = $previousRow;
        }
    }

    $pairs = $kind === 'services'
        ? ['name' => 'name_en', 'summary' => 'summary_en', 'description' => 'description_en']
        : ['role' => 'role_en', 'area' => 'area_en', 'bio' => 'bio_en', 'studies' => 'studies_en', 'degrees' => 'degrees_en'];
    $listPairs = $kind === 'services'
        ? ['services' => 'services_en', 'steps' => 'steps_en']
        : ['specialties' => 'specialties_en'];

    foreach ($rows as &$row) {
        $previous = $previousBySlug[$row['slug']] ?? [];
        if ($kind === 'team') $row['name_en'] = $row['name'];
        foreach ($pairs as $sourceField => $targetField) {
            if (trim((string) ($row[$sourceField] ?? '')) === '' || ($row[$sourceField] ?? null) !== ($previous[$sourceField] ?? null)) {
                $row[$targetField] = '';
            } else {
                $row[$targetField] = $previous[$targetField] ?? '';
            }
        }
        foreach ($listPairs as $sourceField => $targetField) {
            $sourceLines = $row[$sourceField] ?? [];
            $previousLines = $previous[$sourceField] ?? null;
            $row[$targetField] = $sourceLines === $previousLines && is_array($previous[$targetField] ?? null)
                ? array_values($previous[$targetField])
                : [];
        }
    }
    unset($row);
}

function admin_missing_translations(): array
{
    $missing = [];
    foreach (admin_content_sections() as $section) {
        foreach ($section['fields'] as $key => $definition) {
            if (!str_ends_with($key, '_en')) continue;
            $sourceKey = substr($key, 0, -3);
            $sourceDefinition = $section['fields'][$sourceKey] ?? null;
            if (!$sourceDefinition) continue;

            $source = site_setting($sourceKey, $sourceDefinition[1]);
            $translation = site_setting($key, $definition[1]);
            if (trim($source) !== '' && trim($translation) === '') $missing[] = $sourceKey;
        }
    }

    $statsDefault = admin_content_sections()['home']['fields']['stats.items'][1] ?? '[]';
    $stats = json_decode(site_setting('stats.items', $statsDefault), true);
    foreach (is_array($stats) ? $stats : [] as $index => $item) {
        if (is_array($item) && trim((string) ($item['title'] ?? '')) !== '' && trim((string) ($item['title_en'] ?? '')) === '') {
            $missing[] = 'stats.items[' . $index . '].title';
        }
    }

    foreach (['services', 'team'] as $kind) {
        $rows = json_decode(site_setting('content.' . $kind, ''), true);
        if (!is_array($rows)) $rows = $kind === 'services' ? default_services() : default_team();
        $pairs = $kind === 'services'
            ? ['name' => 'name_en', 'summary' => 'summary_en', 'description' => 'description_en']
            : ['role' => 'role_en', 'area' => 'area_en', 'bio' => 'bio_en', 'studies' => 'studies_en', 'degrees' => 'degrees_en'];
        $listPairs = $kind === 'services'
            ? ['services' => 'services_en', 'steps' => 'steps_en']
            : ['specialties' => 'specialties_en'];
        foreach ($pairs as $sourceField => $targetField) {
            foreach ($rows as $index => $row) {
                if (is_array($row) && trim((string) ($row[$sourceField] ?? '')) !== '' && trim((string) ($row[$targetField] ?? '')) === '') {
                    $missing[] = 'content.' . $kind . '[' . $index . '].' . $sourceField;
                }
            }
        }
        foreach ($listPairs as $sourceField => $targetField) {
            foreach ($rows as $rowIndex => $row) {
                $sourceLines = is_array($row[$sourceField] ?? null) ? $row[$sourceField] : [];
                $translations = is_array($row[$targetField] ?? null) ? $row[$targetField] : [];
                foreach ($sourceLines as $lineIndex => $line) {
                    if (trim((string) $line) !== '' && trim((string) ($translations[$lineIndex] ?? '')) === '') {
                        $missing[] = 'content.' . $kind . '[' . $rowIndex . '].' . $sourceField . '[' . $lineIndex . ']';
                    }
                }
            }
        }
    }

    foreach (['services', 'team'] as $kind) {
        foreach (['intro_title', 'intro_text'] as $field) {
            $key = $kind . '.' . $field;
            if (trim(site_setting($key, '')) !== '' && trim(site_setting($key . '_en', '')) === '') $missing[] = $key;
        }
    }
    return array_values(array_unique($missing));
}

function admin_publish_changes(string $section, array $changes, string $action = 'Contenido guardado'): void
{
    global $pdo;
    if (!$pdo->inTransaction()) throw new RuntimeException('El guardado requiere una transacción.');
    $allowed = admin_section_keys($section);
    if (!$allowed || array_diff(array_keys($changes), $allowed)) throw new RuntimeException('El contenido no corresponde a esta sección.');
    // Serializa las ediciones y obtiene una copia de los valores que serán reemplazados.
    $current = $pdo->query('SELECT setting_key, setting_value FROM site_settings FOR UPDATE')->fetchAll(PDO::FETCH_KEY_PAIR);
    $before = [];
    $after = [];
    foreach ($changes as $key => $value) {
        if ($value !== null && !is_string($value)) throw new RuntimeException('El contenido de la versión es inválido.');
        $before[$key] = $current[$key] ?? null;
        $after[$key] = $value;
    }
    if ($before === $after) return;
    foreach ($after as $key => $value) {
        if ($value === null) {
            $pdo->prepare('DELETE FROM site_settings WHERE setting_key = ?')->execute([$key]);
        } else {
            admin_save_setting($key, $value);
        }
    }
    $statement = $pdo->prepare('INSERT INTO site_revisions (section, username, action_label, before_data, after_data, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $statement->execute([$section, $_SESSION['admin_username'] ?? 'Administrador', $action,
        json_encode($before, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        json_encode($after, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), date('Y-m-d H:i:s')]);
}
