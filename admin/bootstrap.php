<?php

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/content.php';
require_once __DIR__ . '/editor.php';
require_once __DIR__ . '/auth.php';
date_default_timezone_set('America/Tegucigalpa');

header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    $sessionDirectory = sys_get_temp_dir();
    if (is_dir($sessionDirectory) && is_writable($sessionDirectory)) {
        session_save_path($sessionDirectory);
    }
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Strict',
    ]);
    session_start();
}

if (!$pdo instanceof PDO) {
    http_response_code(503);
    exit('No fue posible conectar con la base de datos. Revisa las credenciales de Hostinger.');
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS admin_users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(80) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_login_at DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS site_settings (
        setting_key VARCHAR(120) PRIMARY KEY,
        setting_value LONGTEXT NOT NULL,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

admin_prepare_auth();

function admin_exists(): bool
{
    global $pdo;
    return (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() > 0;
}

function admin_is_logged_in(): bool
{
    global $pdo;
    if (empty($_SESSION['admin_user_id'])) return false;
    $statement = $pdo->prepare('SELECT auth_version FROM admin_users WHERE id = ?');
    $statement->execute([$_SESSION['admin_user_id']]);
    $version = $statement->fetchColumn();
    if ($version !== false && isset($_SESSION['admin_auth_version']) && (int)$version === (int)$_SESSION['admin_auth_version']) return true;
    $_SESSION = [];
    return false;
}

function admin_require_login(): void
{
    if (!admin_is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf'];
}

function admin_verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(admin_csrf_token(), $token)) {
        http_response_code(403);
        exit('La sesión expiró. Regresa al panel e inténtalo nuevamente.');
    }
}

function admin_save_setting(string $key, string $value): void
{
    global $pdo;
    $statement = $pdo->prepare(
        'INSERT INTO site_settings (setting_key, setting_value) VALUES (:key, :value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $statement->execute([':key' => $key, ':value' => $value]);
}

function admin_upload_image(string $field, string $folder): ?string
{
    if (!isset($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK || !is_string($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name']) || $_FILES[$field]['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('La imagen no pudo subirse o supera los 5 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Solo se permiten imágenes JPG, PNG o WebP.');
    }
    if (!getimagesize($_FILES[$field]['tmp_name'])) {
        throw new RuntimeException('El archivo no contiene una imagen válida.');
    }

    $relativeFolder = 'uploads/' . trim($folder, '/');
    $absoluteFolder = dirname(__DIR__) . '/' . $relativeFolder;
    if (!is_dir($absoluteFolder) && !mkdir($absoluteFolder, 0755, true) && !is_dir($absoluteFolder)) {
        throw new RuntimeException('No se pudo crear la carpeta de imágenes.');
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $absoluteFolder . '/' . $filename)) {
        throw new RuntimeException('No se pudo guardar la imagen.');
    }

    $GLOBALS['admin_new_uploads'][] = $absoluteFolder . '/' . $filename;

    return $relativeFolder . '/' . $filename;
}

function admin_validate_setting(string $value, array $definition): void
{
    [$label, , $type] = $definition;
    // El contrato permite texto vacío; no equivale a una clave ausente.
    if ($value === '' && !in_array($type, ['number', 'visibility'], true)) {
        return;
    }
    if ($type === 'url') {
        $parts = parse_url($value);
        if (!filter_var($value, FILTER_VALIDATE_URL) || !is_array($parts)
            || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment']) || !in_array($parts['path'] ?? '', ['', '/'], true)) {
            throw new RuntimeException('Ingresa el dominio completo con https://, sin rutas ni parámetros.');
        }
    }
    if ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Ingresa un correo válido.');
    }
    if ($type === 'visibility' && !in_array($value, ['0', '1'], true)) {
        throw new RuntimeException('Selecciona si se debe mostrar el icono de ' . $label . '.');
    }
    $coordinateLimit = str_contains(strtolower($label), 'latitud') ? 90 : 180;
    if ($type === 'coordinate' && (!is_numeric($value) || abs((float) $value) > $coordinateLimit)) {
        throw new RuntimeException('Ingresa una coordenada válida para: ' . $label . '.');
    }
    if ($type === 'link' && site_external_link($value) === '') {
        throw new RuntimeException('Ingresa un enlace completo que comience con https:// en: ' . $label . '.');
    }
    if ($type === 'button_link' && site_button_link($value) === '') {
        throw new RuntimeException('Usa una página del sitio, un ancla como #contacto o un enlace completo con https:// en: ' . $label . '.');
    }
    if ($type === 'whatsapp' && (!preg_match('/^[+\d\s()-]+$/D', $value) || strlen(preg_replace('/\D/', '', $value)) < 8 || strlen(preg_replace('/\D/', '', $value)) > 15)) {
        throw new RuntimeException('Ingresa el WhatsApp con código de país, por ejemplo +504 9999 9999.');
    }
    if ($type === 'number' && (!ctype_digit($value) || strlen($value) > 9)) {
        throw new RuntimeException('Ingresa un número entero positivo en: ' . $label . '.');
    }
    if ($label === 'Clientes satisfechos (%)' && (int) $value > 100) {
        throw new RuntimeException('El porcentaje no puede superar 100.');
    }
}

function admin_validate_items($items, array $fields): array
{
    if (!is_array($items) || count($items) > 100) {
        throw new RuntimeException('La lista enviada no es válida.');
    }
    $slugs = [];
    foreach ($items as $index => $item) {
        if (!ctype_digit((string) $index) || !is_array($item)) {
            throw new RuntimeException('El elemento enviado no es válido.');
        }
        foreach ($fields as $field) {
            if (!isset($item[$field]) || !is_string($item[$field]) || ($field === 'name' && trim($item[$field]) === '')) {
                throw new RuntimeException('Completa todos los campos del elemento.');
            }
        }
        $slug = $item['slug'] ?? '';
        if (!is_string($slug) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) || isset($slugs[$slug])) {
            throw new RuntimeException('El identificador del elemento no es válido o está repetido.');
        }
        $slugs[$slug] = true;
    }
    return $items;
}

function admin_image_path(string $value): string
{
    $path = site_media_url($value);
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    return preg_match('~^(?:img|uploads)/~', $path) && strpos(rawurldecode($path), '..') === false
        ? $path : '';
}

function admin_image_preview(string $value): string
{
    $path = admin_image_path($value);
    return $path === '' || preg_match('~^https?://~i', $path) ? $path : '../' . $path;
}

function admin_content_sections(): array
{
    return [
        'general' => [
            'title' => 'Datos generales',
            'fields' => [
                'site.name' => ['Nombre de la firma', 'AMS Legal Solutions', 'text'],
                'site.location' => ['Ubicación corta', 'Tegucigalpa · Honduras', 'text'],
                'site.location_en' => ['Ubicación corta (inglés)', 'Tegucigalpa · Honduras', 'text'],
                'site.url' => ['URL del sitio (dominio canónico)', 'https://amslegalsolutions.com', 'url'],
                'site.footer_description' => ['Descripción del pie de página', 'Asesoría jurídica integral para empresas y personas. Defendemos tus intereses con criterio y discreción.', 'textarea'],
                'site.footer_description_en' => ['Descripción del pie de página (inglés)', 'Comprehensive legal advisory for businesses and individuals.', 'textarea'],
                'contact.address' => ['Dirección', 'Boulevard Morazán, Tegucigalpa, Honduras', 'text'],
                'contact.address_en' => ['Dirección (inglés)', 'Boulevard Morazán, Tegucigalpa, Honduras', 'text'],
                'contact.phone' => ['Teléfono', '+504 8923-3205', 'text'],
                'contact.email' => ['Correo visible', '', 'email'],
                'contact.recipient_email' => ['Correo receptor del formulario', '', 'email'],
                'contact.hours' => ['Horario', 'Lunes a viernes · 8:00 – 17:00', 'text'],
                'contact.hours_en' => ['Horario (inglés)', 'Monday to Friday · 8:00 AM – 5:00 PM', 'text'],
                'business.locality' => ['Ciudad o localidad', 'Tegucigalpa', 'text'],
                'business.locality_en' => ['Ciudad o localidad (inglés)', 'Tegucigalpa', 'text'],
                'business.country' => ['País', 'Honduras', 'text'],
                'business.country_en' => ['País (inglés)', 'Honduras', 'text'],
                'business.area_served' => ['Áreas atendidas', 'Tegucigalpa, Honduras', 'textarea'],
                'business.area_served_en' => ['Áreas atendidas (inglés)', 'Tegucigalpa, Honduras', 'textarea'],
                'business.latitude' => ['Latitud (opcional)', '', 'coordinate'],
                'business.longitude' => ['Longitud (opcional)', '', 'coordinate'],
                'business.opening_hours_schema' => ['Horario estructurado (opcional)', '', 'text'],
                'contact.heading' => ['Título de contacto', 'Agenda tu consulta inicial.', 'text'],
                'contact.heading_en' => ['Título de contacto (inglés)', 'Schedule your initial consultation.', 'text'],
                'contact.intro' => ['Texto de contacto', 'Cuéntanos tu caso. Te responderemos con discreción y agendaremos una primera reunión sin compromiso.', 'textarea'],
                'contact.intro_en' => ['Texto de contacto (inglés)', 'Tell us about your matter. We will respond with discretion and arrange an initial meeting.', 'textarea'],
                'firm.experience' => ['Cifra de experiencia', 'Más de 10 años de experiencia', 'text'],
                'firm.experience_en' => ['Cifra de experiencia (inglés)', 'More than 10 years of experience', 'text'],
                'contact.whatsapp' => ['WhatsApp con código de país', '+504 8923-3205', 'whatsapp'],
                'contact.map_url' => ['Enlace de ubicación en Google Maps', '', 'link'],
                'social.facebook' => ['Página de Facebook', '', 'link'],
                'social.facebook_visible' => ['Mostrar icono de Facebook', '1', 'visibility'],
                'social.instagram' => ['Perfil de Instagram', '', 'link'],
                'social.instagram_visible' => ['Mostrar icono de Instagram', '1', 'visibility'],
                'social.linkedin' => ['Página de LinkedIn', '', 'link'],
                'social.linkedin_visible' => ['Mostrar icono de LinkedIn', '1', 'visibility'],
                'header.cta_label' => ['Texto del botón del encabezado', 'Agendar cita', 'text'],
                'header.cta_label_en' => ['Texto del botón del encabezado (inglés)', 'Schedule a meeting', 'text'],
                'header.cta_url' => ['Destino del botón del encabezado', 'contacto.php', 'button_link'],
            ],
        ],
        'home' => [
            'title' => 'Página de inicio',
            'fields' => [
                'home.hero_title' => ['Título principal (H1)', 'Estrategia legal en tus decisiones más importantes.', 'textarea'],
                'home.hero_title_en' => ['Título principal (H1, inglés)', 'Legal strategy for your most important decisions.', 'textarea'],
                'home.hero_description' => ['Descripción principal', 'Somos un bufete de abogados y firma legal en Tegucigalpa. Brindamos asesoría legal corporativa, laboral, civil y representación para empresas y personas en Honduras.', 'textarea'],
                'home.hero_description_en' => ['Descripción principal (inglés)', 'We are a law firm in Tegucigalpa providing corporate, labor and civil counsel and legal representation for businesses and individuals in Honduras.', 'textarea'],
                'home.primary_label' => ['Texto del primer botón', 'Solicitar consulta →', 'text'],
                'home.primary_url' => ['Destino del primer botón', '#contacto', 'button_link'],
                'home.secondary_label' => ['Texto del segundo botón', 'Ver áreas', 'text'],
                'home.secondary_url' => ['Destino del segundo botón', '#areas', 'button_link'],
                'home.primary_label_en' => ['Texto del primer botón (inglés)', 'Request a consultation →', 'text'],
                'home.secondary_label_en' => ['Texto del segundo botón (inglés)', 'View practice areas', 'text'],
                'home.services_title' => ['Título de áreas', 'Especialidades de la firma', 'text'],
                'home.services_title_en' => ['Título de áreas (inglés)', 'Firm practice areas', 'text'],
                'home.services_text' => ['Introducción de áreas', 'Seis áreas de práctica con equipos dedicados, cada una respaldada por años de experiencia ante tribunales hondureños.', 'textarea'],
                'home.services_text_en' => ['Introducción de áreas (inglés)', 'Six practice areas with dedicated teams, supported by experience before Honduran courts.', 'textarea'],
                'home.about_title' => ['Título sobre la firma', 'Un despacho construido sobre la confianza y los resultados.', 'textarea'],
                'home.about_title_en' => ['Título sobre la firma (inglés)', 'A law firm built on trust and results.', 'textarea'],
                'home.about_p1' => ['Primer párrafo', 'AMS Legal Solutions nace en Tegucigalpa con una convicción: la excelencia jurídica también se mide por la cercanía. Acompañamos a empresas y familias en cada decisión, con una mirada estratégica y profundamente ética.', 'textarea'],
                'home.about_p1_en' => ['Primer párrafo (inglés)', 'AMS Legal Solutions was founded in Tegucigalpa with a clear conviction: legal excellence is also measured by closeness. We advise businesses and families with strategic vision and strong ethics.', 'textarea'],
                'home.about_p2' => ['Segundo párrafo', 'Como despacho de abogados en Tegucigalpa, combinamos experiencia litigiosa, visión de negocio y un compromiso cercano con cada cliente.', 'textarea'],
                'home.about_p2_en' => ['Segundo párrafo (inglés)', 'As a law firm in Tegucigalpa, we combine litigation experience, business insight and a close commitment to every client.', 'textarea'],
                'home.team_title' => ['Título del equipo', 'Abogados que te representan', 'text'],
                'home.team_title_en' => ['Título del equipo (inglés)', 'Lawyers who represent you', 'text'],
                'stats.items' => ['Cifras editables (JSON)', '[{"value":"10","title":"Años de experiencia","title_en":"Years of experience","suffix":"+","active":"1","order":"1"},{"value":"876","title":"Casos resueltos","title_en":"Cases resolved","suffix":"+","active":"1","order":"2"},{"value":"6","title":"Abogados expertos","title_en":"Expert lawyers","suffix":"","active":"1","order":"3"}]', 'textarea'],
            ],
        ],
        'firm' => [
            'title' => 'Sobre la firma',
            'fields' => [
                'firm.hero_title' => ['Título principal', 'Un despacho construido sobre la confianza y los resultados.', 'textarea'],
                'firm.hero_title_en' => ['Título principal (inglés)', 'A law firm built on trust and results.', 'textarea'],
                'firm.hero_text' => ['Introducción', 'Más de 10 años de experiencia acompañando a empresas y familias en Tegucigalpa con cercanía y criterio.', 'textarea'],
                'firm.hero_text_en' => ['Introducción (inglés)', 'More than 10 years of experience advising companies and families in Tegucigalpa with closeness and sound judgment.', 'textarea'],
                'firm.history_title' => ['Título de historia', 'Más de 10 años de experiencia', 'text'],
                'firm.history_title_en' => ['Título de historia (inglés)', 'More than 10 years of experience', 'text'],
                'firm.history_p1' => ['Historia, párrafo 1', 'AMS Legal Solutions nació con un grupo reducido de abogados decididos a ofrecer un servicio jurídico distinto: técnico, cercano y con visión de largo plazo. Hoy somos un equipo multidisciplinario que representa a empresas nacionales, inversionistas extranjeros y familias hondureñas.', 'textarea'],
                'firm.history_p1_en' => ['Historia, párrafo 1 (inglés)', 'AMS Legal Solutions began with a small group of lawyers committed to offering a different legal service: technical, approachable and focused on the long term.', 'textarea'],
                'firm.history_p2' => ['Historia, párrafo 2', 'Cada caso —grande o pequeño— recibe la misma exigencia: entender a fondo, actuar con estrategia y comunicar con claridad en cada paso del proceso.', 'textarea'],
                'firm.history_p2_en' => ['Historia, párrafo 2 (inglés)', 'Every matter—large or small—receives the same standard: thorough understanding, a strategic approach and clear communication throughout the process.', 'textarea'],
                'firm.quote' => ['Frase institucional', 'Creemos que la excelencia jurídica se mide tanto por el resultado como por la confianza con que acompañamos cada decisión de nuestros clientes.', 'textarea'],
                'firm.quote_en' => ['Frase institucional (inglés)', 'We believe legal excellence is measured both by results and by the trust with which we support every client decision.', 'textarea'],
                'firm.quote_author' => ['Autor de la frase', 'Socios fundadores, AMS Legal Solutions', 'text'],
                'firm.quote_author_en' => ['Autor de la frase (inglés)', 'Founding partners, AMS Legal Solutions', 'text'],
                'firm.values_title' => ['Título de valores', 'Lo que guía cada decisión que tomamos', 'text'],
                'firm.values_title_en' => ['Título de valores (inglés)', 'What guides every decision we make', 'text'],
                'firm.value_1_name' => ['Nombre del valor 1', 'Ética', 'text'],
                'firm.value_1_description' => ['Descripción del valor 1', 'La integridad guía cada consejo y cada actuación ante tribunales.', 'textarea'],
                'firm.value_2_name' => ['Nombre del valor 2', 'Rigor', 'text'],
                'firm.value_2_description' => ['Descripción del valor 2', 'Análisis profundo y estrategia clara en cada asunto que tomamos.', 'textarea'],
                'firm.value_3_name' => ['Nombre del valor 3', 'Cercanía', 'text'],
                'firm.value_3_description' => ['Descripción del valor 3', 'Comunicación directa y disponibilidad real con cada cliente.', 'textarea'],
                'firm.value_4_name' => ['Nombre del valor 4', 'Resultados', 'text'],
                'firm.value_4_description' => ['Descripción del valor 4', 'Medimos nuestro éxito por el impacto real en quienes confían en nosotros.', 'textarea'],
            ],
        ],
        'seo' => [
            'title' => 'SEO y Google',
            'fields' => [
                'seo.home_title' => ['Título de Inicio', 'Abogados en Honduras | AMS Legal Solutions', 'text'],
                'seo.home_title_en' => ['Título de Inicio (English)', 'Lawyers in Honduras | AMS Legal Solutions', 'text'],
                'seo.home_description' => ['Descripción de Inicio', 'Firma legal en Tegucigalpa que brinda asesoría corporativa, laboral, civil y representación legal para empresas y personas en Honduras.', 'textarea'],
                'seo.home_description_en' => ['Descripción de Inicio (English)', 'Law firm in Tegucigalpa providing corporate and labor counsel and legal representation for businesses and individuals in Honduras.', 'textarea'],
                'seo.services_title' => ['Título de Áreas', 'Servicios legales en Honduras | AMS Legal Solutions', 'text'],
                'seo.services_title_en' => ['Título de Áreas (English)', 'Legal Services in Honduras | AMS Legal Solutions', 'text'],
                'seo.services_description' => ['Descripción de Áreas', 'Conoce nuestras áreas de práctica legal para empresas y personas en Honduras.', 'textarea'],
                'seo.services_description_en' => ['Descripción de Áreas (English)', 'Explore our legal practice areas for businesses and individuals in Honduras.', 'textarea'],
                'seo.firm_title' => ['Título de Firma', 'Nuestra firma de abogados | AMS Legal Solutions', 'text'],
                'seo.firm_title_en' => ['Título de Firma (English)', 'Our Law Firm | AMS Legal Solutions', 'text'],
                'seo.firm_description' => ['Descripción de Firma', 'Conoce la historia, los valores y el enfoque profesional de AMS Legal Solutions en Tegucigalpa.', 'textarea'],
                'seo.firm_description_en' => ['Descripción de Firma (English)', 'Learn about AMS Legal Solutions, our values and professional approach.', 'textarea'],
                'seo.team_title' => ['Título de Abogados', 'Abogados en Tegucigalpa | AMS Legal Solutions', 'text'],
                'seo.team_title_en' => ['Título de Abogados (English)', 'Lawyers in Tegucigalpa | AMS Legal Solutions', 'text'],
                'seo.team_description' => ['Descripción de Abogados', 'Conoce al equipo de abogados de AMS Legal Solutions y sus áreas de especialidad.', 'textarea'],
                'seo.team_description_en' => ['Descripción de Abogados (English)', 'Meet the AMS Legal Solutions lawyers and their areas of expertise.', 'textarea'],
                'seo.contact_title' => ['Título de Contacto', 'Consulta legal en Tegucigalpa | AMS Legal Solutions', 'text'],
                'seo.contact_title_en' => ['Título de Contacto (English)', 'Legal Consultation in Tegucigalpa | AMS Legal Solutions', 'text'],
                'seo.contact_description' => ['Descripción de Contacto', 'Agenda una consulta legal con AMS Legal Solutions en Tegucigalpa, Honduras.', 'textarea'],
                'seo.contact_description_en' => ['Descripción de Contacto (English)', 'Schedule a legal consultation with AMS Legal Solutions in Honduras.', 'textarea'],
            ],
        ],
    ];
}
