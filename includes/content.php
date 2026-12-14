<?php

function site_language(): string
{
    if (!empty($GLOBALS['cms_preview_language']) && in_array($GLOBALS['cms_preview_language'], ['es', 'en'], true)) {
        return $GLOBALS['cms_preview_language'];
    }
    $language = strtolower((string) ($_GET['lang'] ?? ''));
    if ($language === 'en') return 'en';
    $script = basename($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '');
    $prefix = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if (preg_match('~/en(?:/|$)~', $prefix . '/')) return 'en';
    return 'es';
}

function site_text(string $es, string $en): string
{
    return site_language() === 'en' ? $en : $es;
}

function site_setting_language(string $key, string $default = '', ?string $language = null): string
{
    $language = $language ?: site_language();
    if ($language === 'en') {
        $translated = site_setting($key . '_en', '');
        if ($translated !== '') return $translated;
        // English never inherits an existing Spanish database value. The caller supplies
        // the English default; missing content is explicitly reported by the panel.
        return $default;
    }
    $spanish = site_setting($key, $default);
    return $spanish !== '' ? $spanish : $default;
}

function site_missing_translations(array $keys): array
{
    $missing = [];
    foreach ($keys as $key) {
        if (trim(site_setting($key . '_en', '')) === '') $missing[] = $key;
    }
    return $missing;
}

function cms_load_settings(): array
{
    global $pdo;
    static $loaded = false;
    static $settings = [];

    if ($loaded) {
        return $settings;
    }

    $loaded = true;
    if (!$pdo instanceof PDO) {
        return $settings;
    }

    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $error) {
        // La tabla se crea desde /admin. Mientras tanto se usan los valores actuales.
        error_log('No se pudo leer site_settings: ' . $error->getMessage());
    }

    return $settings;
}

function site_setting(string $key, string $default = ''): string
{
    if (isset($GLOBALS['cms_preview_settings']) && array_key_exists($key, $GLOBALS['cms_preview_settings'])) {
        return $GLOBALS['cms_preview_settings'][$key];
    }
    $settings = cms_load_settings();
    return array_key_exists($key, $settings) ? $settings[$key] : $default;
}

function site_json_setting(string $key, array $default): array
{
    $value = site_setting($key, '');
    if ($value === '') {
        return $default;
    }

    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : $default;
}

function site_stats(): array
{
    $stats = site_json_setting('stats.items', [
        ['value' => '10', 'title' => 'Años de experiencia', 'title_en' => 'Years of experience', 'suffix' => '+', 'active' => '1', 'order' => '1'],
        ['value' => '876', 'title' => 'Casos resueltos', 'title_en' => 'Cases resolved', 'suffix' => '+', 'active' => '1', 'order' => '2'],
        ['value' => '6', 'title' => 'Abogados expertos', 'title_en' => 'Expert lawyers', 'suffix' => '', 'active' => '1', 'order' => '3'],
    ]);
    $stats = array_values(array_filter($stats, 'is_array'));
    usort($stats, static fn (array $a, array $b): int => ((int) ($a['order'] ?? 999)) <=> ((int) ($b['order'] ?? 999)));
    return array_values(array_filter($stats, static fn (array $stat): bool => ($stat['active'] ?? '1') !== '0'));
}

function site_e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function site_lines(string $value): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $value) ?: []), static fn ($line) => $line !== ''));
}

// Las rutas guardadas son públicas: uploads/branding/archivo.png, no rutas del disco.
function site_media_url(string $value, string $default = ''): string
{
    if (!empty($GLOBALS['cms_preview_active']) && in_array($value, $GLOBALS['cms_preview_images'] ?? [], true)) return $value;
    $value = trim($value);
    if ($value === '' || preg_match('/[\x00-\x20\\\\]/', $value)) {
        return $default;
    }
    if (preg_match('~^https?://~i', $value)) {
        return filter_var($value, FILTER_VALIDATE_URL) ? $value : $default;
    }
    if (str_contains($value, ':') || str_starts_with($value, '//') || preg_match('~(^|/)\.\.?(/|$)~', $value)) {
        return $default;
    }
    return $value;
}

function site_external_link(string $value): string
{
    $value = trim($value);
    $parts = parse_url($value);
    return filter_var($value, FILTER_VALIDATE_URL) && is_array($parts)
        && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        && !isset($parts['user']) && !isset($parts['pass']) ? $value : '';
}

function site_button_link(string $value): string
{
    $value = trim($value);
    if (site_external_link($value) !== '') return $value;
    return preg_match('/^(?:(?:index|servicios|equipo|contacto|sobre_la_firma)\.php(?:#[a-zA-Z0-9_-]+)?|#[a-zA-Z][a-zA-Z0-9_-]*)$/D', $value) ? $value : '';
}

function site_button_url(string $key, string $default): string
{
    return site_button_link(site_setting($key, $default)) ?: $default;
}

function site_contact_links(): array
{
    $links = [];
    $mapLabel = site_language() === 'en' ? 'Directions' : 'Cómo llegar';
    foreach ([$mapLabel => 'contact.map_url'] as $label => $key) {
        $url = site_external_link(site_setting($key, ''));
        if ($url !== '') $links[$label] = $url;
    }
    return array_replace($links, site_social_links());
}

function site_social_links(bool $visibleOnly = true): array
{
    $links = [];
    foreach ([
        'Facebook' => ['social.facebook', 'social.facebook_visible'],
        'Instagram' => ['social.instagram', 'social.instagram_visible'],
        'LinkedIn' => ['social.linkedin', 'social.linkedin_visible'],
    ] as $label => [$urlKey, $visibilityKey]) {
        if ($visibleOnly && site_setting($visibilityKey, '1') !== '1') continue;
        $url = site_external_link(site_setting($urlKey, ''));
        if ($url !== '') $links[$label] = $url;
    }
    return $links;
}

function site_social_icon(string $label): string
{
    $icons = [
        'Facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V10H7.3v3h2.8v8h3.4z" fill="currentColor"/></svg>',
        'Instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.7" r="1.2" fill="currentColor"/></svg>',
        'LinkedIn' => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5.2 8.6A1.8 1.8 0 1 0 5.2 5a1.8 1.8 0 0 0 0 3.6ZM3.7 10h3v10h-3zM9 10h2.9v1.4h.1A3.2 3.2 0 0 1 14.9 9.8c3.1 0 3.7 2 3.7 4.5V20h-3v-5c0-1.2 0-2.8-1.8-2.8s-2 1.3-2 2.7V20H9z" fill="currentColor"/></svg>',
    ];
    return $icons[$label] ?? '';
}

function site_media(string $key, string $default): string
{
    return site_media_url(site_setting($key, $default), $default);
}

// Normaliza el contrato JSON del panel sin dejar índices ausentes en las vistas.
function site_collection(string $key, array $defaults, array $fields, array $listFields = []): array
{
    $raw = site_setting($key, '');
    if ($raw === '') {
        return $defaults;
    }
    $rows = json_decode($raw, true);
    if (!is_array($rows) || $rows !== array_values($rows) || !str_starts_with(ltrim($raw), '[')) {
        error_log('Colección inválida: ' . $key);
        return $defaults;
    }
    $items = [];
    $slugs = [];
    foreach ($rows as $row) {
        if (!is_array($row) || !is_string($row['slug'] ?? null) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $row['slug']) || isset($slugs[$row['slug']]) || !is_string($row['name'] ?? null) || trim($row['name']) === '') {
            error_log('Registro inválido: ' . $key);
            return $defaults;
        }
        $item = [];
        foreach ($fields as $field) {
            $item[$field] = is_string($row[$field] ?? null) ? $row[$field] : '';
        }
        foreach ($listFields as $field) {
            $item[$field] = is_array($row[$field] ?? null) ? array_values(array_filter($row[$field], 'is_string')) : [];
        }
        $slugs[$row['slug']] = true;
        $items[] = $item;
    }
    return $items;
}

function site_services(): array
{
    return site_collection('content.services', default_services(), ['slug', 'name', 'name_en', 'summary', 'summary_en', 'description', 'description_en'], ['services', 'services_en', 'steps', 'steps_en']);
}

function site_team(): array
{
    $team = site_collection('content.team', default_team(), ['slug', 'name', 'name_en', 'role', 'role_en', 'area', 'area_en', 'bio', 'bio_en', 'phone', 'email', 'studies', 'studies_en', 'degrees', 'degrees_en', 'active', 'order', 'image'], ['specialties', 'specialties_en']);
    $active = array_values(array_filter($team, static fn ($member) => ($member['active'] ?? '1') !== '0'));
    usort($active, static function ($a, $b) {
        return ((int) ($a['order'] ?? 999)) <=> ((int) ($b['order'] ?? 999));
    });
    return $active;
}

function default_services(): array
{
    return [
        ['slug' => 'corporativo', 'name' => 'Derecho Corporativo', 'name_en' => 'Corporate Law', 'summary' => 'Constitución de sociedades, gobernanza, fusiones y contratos mercantiles.', 'summary_en' => 'Company formation, governance, mergers and commercial contracts.', 'description' => 'Acompañamos a empresas hondureñas y a inversionistas extranjeros en cada etapa de su ciclo de vida corporativo: constitución, gobernanza, financiamiento, fusiones y adquisiciones.', 'description_en' => 'We advise Honduran companies and foreign investors throughout the corporate life cycle: formation, governance, financing, mergers and acquisitions.', 'services' => ['Constitución de sociedades y sucursales', 'Gobernanza corporativa y actas', 'Fusiones, adquisiciones y due diligence', 'Contratos mercantiles y de inversión'], 'services_en' => ['Company and branch formation', 'Corporate governance and minutes', 'Mergers, acquisitions and due diligence', 'Commercial and investment contracts'], 'steps' => ['Diagnóstico legal del negocio y sus riesgos.', 'Diseño de estructura societaria a medida.', 'Acompañamiento continuo ante cambios regulatorios.'], 'steps_en' => ['Legal diagnosis of the business and its risks.', 'Tailored corporate structure design.', 'Ongoing support for regulatory changes.']],
        ['slug' => 'laboral', 'name' => 'Derecho Laboral', 'name_en' => 'Labor Law', 'summary' => 'Relaciones laborales, conflictos, cumplimiento y negociación colectiva.', 'summary_en' => 'Employment relations, disputes, compliance and collective bargaining.', 'description' => 'Asesoramos a empleadores y trabajadores en el diseño de relaciones laborales sólidas, la resolución de conflictos y el cumplimiento normativo.', 'description_en' => 'We advise employers and employees on sound employment relationships, dispute resolution and regulatory compliance.', 'services' => ['Contratos y reglamentos internos', 'Auditorías de cumplimiento laboral', 'Negociación colectiva', 'Litigio ante juzgados de trabajo'], 'services_en' => ['Employment contracts and internal policies', 'Labor compliance audits', 'Collective bargaining', 'Labor court litigation'], 'steps' => ['Revisión preventiva de riesgos laborales.', 'Mediación antes de escalar a litigio.', 'Representación firme cuando es necesario.'], 'steps_en' => ['Preventive review of labor risks.', 'Mediation before litigation.', 'Strong representation when necessary.']],
        ['slug' => 'penal', 'name' => 'Derecho Penal', 'name_en' => 'Criminal Law', 'summary' => 'Defensa técnica, litigio estratégico y representación judicial.', 'summary_en' => 'Technical defense, strategic litigation and court representation.', 'description' => 'Defendemos con rigor técnico y discreción en procesos penales complejos, desde la investigación hasta el juicio oral.', 'description_en' => 'We defend clients with technical rigor and discretion in complex criminal proceedings, from investigation through trial.', 'services' => ['Defensa en investigación preliminar', 'Representación en juicio oral', 'Delitos económicos y de cuello blanco', 'Recursos y apelaciones'], 'services_en' => ['Defense during preliminary investigation', 'Trial representation', 'Economic and white-collar offenses', 'Appeals and post-trial remedies'], 'steps' => ['Análisis inmediato del expediente y riesgos.', 'Estrategia procesal definida desde el inicio.', 'Acompañamiento personal en cada audiencia.'], 'steps_en' => ['Immediate analysis of the file and risks.', 'Defined procedural strategy from the start.', 'Personal support at every hearing.']],
        ['slug' => 'civil', 'name' => 'Derecho Civil', 'name_en' => 'Civil Law', 'summary' => 'Contratos, obligaciones, bienes y responsabilidad civil.', 'summary_en' => 'Contracts, obligations, property and civil liability.', 'description' => 'Resolvemos conflictos patrimoniales, contractuales y de responsabilidad civil con negociación estratégica y litigio cuando es necesario.', 'description_en' => 'We resolve property, contractual and civil liability disputes through strategic negotiation and litigation when necessary.', 'services' => ['Redacción y revisión de contratos', 'Responsabilidad civil y daños', 'Derechos reales y arrendamientos', 'Cobro judicial y extrajudicial'], 'services_en' => ['Contract drafting and review', 'Civil liability and damages', 'Property rights and leases', 'Judicial and extrajudicial collection'], 'steps' => ['Revisión exhaustiva de antecedentes.', 'Negociación directa cuando conviene al cliente.', 'Litigio decidido cuando no hay acuerdo posible.'], 'steps_en' => ['Thorough review of the background.', 'Direct negotiation when beneficial.', 'Decisive litigation when no agreement is possible.']],
        ['slug' => 'familia', 'name' => 'Familia y Sucesiones', 'name_en' => 'Family and Succession Law', 'summary' => 'Divorcios, custodia, herencias y régimen patrimonial.', 'summary_en' => 'Divorce, custody, inheritance and marital property.', 'description' => 'Acompañamos momentos personales sensibles —divorcios, custodias, herencias— con empatía y firmeza legal.', 'description_en' => 'We assist clients through sensitive personal matters—divorce, custody and inheritance—with empathy and legal rigor.', 'services' => ['Divorcios y separaciones', 'Custodia y pensiones alimenticias', 'Sucesiones testadas e intestadas', 'Planificación patrimonial familiar'], 'services_en' => ['Divorce and separation', 'Custody and child support', 'Testate and intestate succession', 'Family estate planning'], 'steps' => ['Escucha atenta antes de cualquier estrategia.', 'Priorizar acuerdos que protejan a la familia.', 'Litigio solo cuando es la mejor vía.'], 'steps_en' => ['Careful listening before strategy.', 'Prioritize agreements that protect the family.', 'Litigation only when it is the best option.']],
        ['slug' => 'propiedad-intelectual', 'name' => 'Propiedad Intelectual', 'name_en' => 'Intellectual Property', 'summary' => 'Registro de marcas, patentes y protección de activos intangibles.', 'summary_en' => 'Trademark and patent registration and protection of intangible assets.', 'description' => 'Protegemos marcas, patentes, derechos de autor y secretos comerciales en el registro y frente a infracciones.', 'description_en' => 'We protect trademarks, patents, copyrights and trade secrets through registration and infringement defense.', 'services' => ['Registro de marcas y patentes', 'Contratos de licencia y franquicia', 'Defensa ante infracciones', 'Protección de secretos comerciales'], 'services_en' => ['Trademark and patent registration', 'License and franchise agreements', 'Defense against infringement', 'Trade secret protection'], 'steps' => ['Búsqueda y análisis de viabilidad de registro.', 'Gestión activa de la cartera de marcas.', 'Acción rápida frente a infracciones.'], 'steps_en' => ['Search and registration feasibility analysis.', 'Active trademark portfolio management.', 'Prompt action against infringement.']],
    ];
}

function default_team(): array
{
    return [
        ['slug' => 'martinez', 'name' => 'A. Martínez', 'name_en' => 'A. Martínez', 'role' => 'Socio fundador', 'role_en' => 'Founding Partner', 'area' => 'Corporativo y Mercantil', 'area_en' => 'Corporate and Commercial Law', 'bio' => 'Abogado con trayectoria en asesoría corporativa, gobernanza y operaciones mercantiles.', 'bio_en' => 'Lawyer with experience in corporate advisory, governance and commercial transactions.', 'phone' => '', 'email' => '', 'studies' => '', 'studies_en' => '', 'degrees' => '', 'degrees_en' => '', 'specialties' => [], 'specialties_en' => [], 'active' => '1', 'order' => '1', 'image' => 'img/abogado-martinez.jpg'],
        ['slug' => 'andino', 'name' => 'S. Andino', 'name_en' => 'S. Andino', 'role' => 'Socia', 'role_en' => 'Partner', 'area' => 'Laboral y Litigio', 'area_en' => 'Labor and Litigation', 'bio' => 'Abogada especializada en relaciones laborales y negociación colectiva.', 'bio_en' => 'Lawyer specializing in labor relations and collective bargaining, with extensive litigation experience.', 'phone' => '', 'email' => '', 'studies' => '', 'studies_en' => '', 'degrees' => '', 'degrees_en' => '', 'specialties' => [], 'specialties_en' => [], 'active' => '1', 'order' => '2', 'image' => 'img/abogado-andino.jpg'],
    ];
}
