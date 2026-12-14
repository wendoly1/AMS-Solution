<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/content.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$language = site_language();
$isEnglish = $language === 'en';
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$isEnglishDirectory = basename($scriptDirectory) === 'en';
$basePrefix = $isEnglishDirectory ? '../' : '';
$englishQuery = $isEnglish && !$isEnglishDirectory ? '?lang=en' : '';
$text = static fn (string $es, string $en): string => $isEnglish ? $en : $es;
$currentLangPrefix = $isEnglish ? 'en/' : '';
$pageNames = [
    'index.php' => $isEnglish ? 'en/index.php' : 'index.php',
    'servicios.php' => $isEnglish ? 'en/servicios.php' : 'servicios.php',
    'sobre_la_firma.php' => $isEnglish ? 'en/sobre_la_firma.php' : 'sobre_la_firma.php',
    'equipo.php' => $isEnglish ? 'en/equipo.php' : 'equipo.php',
    'contacto.php' => $isEnglish ? 'en/contacto.php' : 'contacto.php',
];
$alternatePrefix = $isEnglish ? '../' : '';
$englishPrefix = $isEnglish ? '' : 'en/';
$spanishPrefix = $isEnglish ? '../' : '';
$metaByPage = [
    'index.php' => ['seo.home_title', 'Abogados en Honduras | AMS Legal Solutions', 'Lawyers in Honduras | AMS Legal Solutions', 'seo.home_description', 'Firma legal en Tegucigalpa que brinda asesoría corporativa, laboral, civil y representación legal para empresas y personas en Honduras.', 'Law firm in Tegucigalpa providing corporate and labor counsel and legal representation for businesses and individuals in Honduras.'],
    'servicios.php' => ['seo.services_title', 'Servicios legales en Honduras | AMS Legal Solutions', 'Legal Services in Honduras | AMS Legal Solutions', 'seo.services_description', 'Conoce nuestras áreas de práctica legal para empresas y personas en Honduras.', 'Explore our legal practice areas for businesses and individuals in Honduras.'],
    'sobre_la_firma.php' => ['seo.firm_title', 'Nuestra firma de abogados | AMS Legal Solutions', 'Our Law Firm | AMS Legal Solutions', 'seo.firm_description', 'Conoce la historia, los valores y el enfoque profesional de AMS Legal Solutions en Tegucigalpa.', 'Learn about AMS Legal Solutions, our values and professional approach.'],
    'equipo.php' => ['seo.team_title', 'Abogados en Tegucigalpa | AMS Legal Solutions', 'Lawyers in Tegucigalpa | AMS Legal Solutions', 'seo.team_description', 'Conoce al equipo de abogados de AMS Legal Solutions y sus áreas de especialidad.', 'Meet the AMS Legal Solutions lawyers and their areas of expertise.'],
    'contacto.php' => ['seo.contact_title', 'Consulta legal en Tegucigalpa | AMS Legal Solutions', 'Legal Consultation in Tegucigalpa | AMS Legal Solutions', 'seo.contact_description', 'Agenda una consulta legal con AMS Legal Solutions en Tegucigalpa, Honduras.', 'Schedule a legal consultation with AMS Legal Solutions in Honduras.'],
];
[$titleKey, $esTitle, $enTitle, $descriptionKey, $esDescription, $enDescription] = $metaByPage[$currentPage] ?? ['', site_setting('site.name', 'AMS Legal Solutions'), 'AMS Legal Solutions', '', 'Asesoría jurídica en Honduras.', 'Legal advisory in Honduras.'];
$pageTitle = $isEnglish ? ($titleKey ? site_setting_language($titleKey, $enTitle) : $enTitle) : ($titleKey ? site_setting($titleKey, $esTitle) : $esTitle);
$pageDescription = $isEnglish ? ($descriptionKey ? site_setting_language($descriptionKey, $enDescription) : $enDescription) : ($descriptionKey ? site_setting($descriptionKey, $esDescription) : $esDescription);
$canonicalPaths = ['index.php' => '', 'servicios.php' => 'servicios.php', 'sobre_la_firma.php' => 'sobre_la_firma.php', 'equipo.php' => 'equipo.php', 'contacto.php' => 'contacto.php'];
$siteUrl = site_media_url(site_setting('site.url', 'https://amslegalsolutions.com'), 'https://amslegalsolutions.com');
if (!preg_match('~^https?://~i', $siteUrl)) {
    $siteUrl = 'https://amslegalsolutions.com';
}
$canonicalSuffix = $canonicalPaths[$currentPage] ?? '';
$homeHref = 'index.php' . $englishQuery;
$spanishLanguageHref = ($isEnglishDirectory ? '../' : '') . ($canonicalSuffix === '' ? 'index.php' : $canonicalSuffix);
$englishLanguageHref = ($isEnglishDirectory ? '' : 'en/') . $canonicalSuffix;
$headerCtaUrl = site_button_url('header.cta_url', 'contacto.php');
if ($englishQuery !== '' && !preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|#)~i', $headerCtaUrl)) {
    $fragment = '';
    $fragmentPosition = strpos($headerCtaUrl, '#');
    if ($fragmentPosition !== false) {
        $fragment = substr($headerCtaUrl, $fragmentPosition);
        $headerCtaUrl = substr($headerCtaUrl, 0, $fragmentPosition);
    }
    $headerCtaUrl .= (strpos($headerCtaUrl, '?') === false ? '?' : '&') . 'lang=en' . $fragment;
}
$canonicalUrl = rtrim($siteUrl, '/') . '/' . ($isEnglish ? 'en/' : '') . $canonicalSuffix;
$alternateEsUrl = rtrim($siteUrl, '/') . '/' . $canonicalSuffix;
$alternateEnUrl = rtrim($siteUrl, '/') . '/en/' . $canonicalSuffix;
$environment = getenv('AMS_ENV') ?: (in_array(strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost')), ['localhost', '127.0.0.1', '::1', '[::1]'], true) ? 'local' : 'production');
$robots = $environment === 'production' ? 'index, follow' : 'noindex, nofollow';
$siteLogo = site_media('site.logo', 'img/ams-logo-header.png');
$siteFavicon = site_media('site.favicon', 'img/favicon.png');
$absoluteSiteUrl = rtrim($siteUrl, '/');
$logoUrl = preg_match('~^https?://~i', $siteLogo) ? $siteLogo : $absoluteSiteUrl . '/' . ltrim($siteLogo, '/');
$businessName = site_setting('site.name', 'AMS Legal Solutions');
$businessPhone = trim(site_setting('contact.phone', ''));
$businessWhatsapp = preg_replace('/\D/', '', site_setting('contact.whatsapp', ''));
$businessEmail = trim(site_setting('contact.email', ''));
$businessAddress = trim(site_setting_language('contact.address', ''));
$businessLocality = trim(site_setting_language('business.locality', 'Tegucigalpa'));
$businessCountry = trim(site_setting_language('business.country', 'Honduras'));
$businessAreaServed = trim(site_setting_language('business.area_served', trim($businessLocality . ', ' . $businessCountry, ', ')));
$businessLatitude = trim(site_setting('business.latitude', ''));
$businessLongitude = trim(site_setting('business.longitude', ''));
$openingHours = trim(site_setting('business.opening_hours_schema', ''));
$postalAddress = ['@type' => 'PostalAddress'];
if ($businessAddress !== '') $postalAddress['streetAddress'] = $businessAddress;
if ($businessLocality !== '') $postalAddress['addressLocality'] = $businessLocality;
if ($businessCountry !== '') $postalAddress['addressCountry'] = $businessCountry;
$businessSchema = [
    '@context' => 'https://schema.org',
    '@graph' => [
        array_filter([
            '@type' => 'Organization',
            '@id' => $absoluteSiteUrl . '/#organization',
            'name' => $businessName,
            'url' => $absoluteSiteUrl . '/',
            'logo' => $logoUrl,
            'telephone' => $businessPhone !== '' ? $businessPhone : null,
            'email' => filter_var($businessEmail, FILTER_VALIDATE_EMAIL) ? $businessEmail : null,
            'address' => count($postalAddress) > 1 ? $postalAddress : null,
            'sameAs' => array_values(site_social_links(false)) ?: null,
            'contactPoint' => $businessWhatsapp !== '' ? [[
                '@type' => 'ContactPoint',
                'telephone' => '+' . $businessWhatsapp,
                'contactType' => 'WhatsApp',
                'url' => 'https://wa.me/' . $businessWhatsapp,
            ]] : null,
        ], static fn ($value) => $value !== null),
        array_filter([
            '@type' => ['LegalService', 'LocalBusiness'],
            '@id' => $absoluteSiteUrl . '/#legal-service',
            'name' => $businessName,
            'url' => $absoluteSiteUrl . '/' . ($isEnglish ? 'en/' : ''),
            'image' => $logoUrl,
            'telephone' => $businessPhone !== '' ? $businessPhone : null,
            'email' => filter_var($businessEmail, FILTER_VALIDATE_EMAIL) ? $businessEmail : null,
            'address' => count($postalAddress) > 1 ? $postalAddress : null,
            'areaServed' => $businessAreaServed !== '' ? $businessAreaServed : null,
            'contactPoint' => $businessWhatsapp !== '' ? [[
                '@type' => 'ContactPoint',
                'telephone' => '+' . $businessWhatsapp,
                'contactType' => 'WhatsApp',
                'url' => 'https://wa.me/' . $businessWhatsapp,
            ]] : null,
            'openingHours' => $openingHours !== '' ? $openingHours : null,
            'geo' => is_numeric($businessLatitude) && is_numeric($businessLongitude)
                && (float) $businessLatitude >= -90 && (float) $businessLatitude <= 90
                && (float) $businessLongitude >= -180 && (float) $businessLongitude <= 180
                    ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $businessLatitude, 'longitude' => (float) $businessLongitude]
                    : null,
            'provider' => ['@id' => $absoluteSiteUrl . '/#organization'],
            'serviceType' => array_values(array_filter(array_map(
                static fn (array $service): string => trim(site_language() === 'en' ? (($service['name_en'] ?? '') ?: ($service['name'] ?? '')) : ($service['name'] ?? '')),
                site_services()
            ))) ?: null,
            'employee' => array_values(array_map(static function (array $member) use ($isEnglish): array {
                $person = [
                    '@type' => 'Person',
                    'name' => $isEnglish ? (($member['name_en'] ?? '') ?: $member['name']) : $member['name'],
                ];
                $person['url'] = rtrim(site_setting('site.url', 'https://amslegalsolutions.com'), '/') . '/' . ($isEnglish ? 'en/' : '') . 'equipo.php#' . rawurlencode($member['slug']);
                $role = $isEnglish ? (($member['role_en'] ?? '') ?: $member['role']) : $member['role'];
                if ($role !== '') $person['jobTitle'] = $role;
                if ($member['image'] !== '') {
                    $personImage = site_media_url($member['image']);
                    $person['image'] = preg_match('~^https?://~i', $personImage) ? $personImage : rtrim(site_setting('site.url', 'https://amslegalsolutions.com'), '/') . '/' . ltrim($personImage, '/');
                }
                if ($member['phone'] !== '') $person['telephone'] = $member['phone'];
                if (filter_var($member['email'], FILTER_VALIDATE_EMAIL)) $person['email'] = $member['email'];
                $specialties = $isEnglish ? ($member['specialties_en'] ?: $member['specialties']) : $member['specialties'];
                if ($specialties) $person['knowsAbout'] = $specialties;
                return $person;
            }, site_team())) ?: null,
        ], static fn ($value) => $value !== null),
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= $isEnglish ? 'en' : 'es' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= site_e($pageTitle) ?></title>
    <meta name="description" content="<?= site_e($pageDescription) ?>">
    <meta name="robots" content="<?= site_e($robots) ?>">
    <link rel="canonical" href="<?= site_e($canonicalUrl) ?>">
    <link rel="alternate" hreflang="es" href="<?= site_e($alternateEsUrl) ?>">
    <link rel="alternate" hreflang="en" href="<?= site_e($alternateEnUrl) ?>">
    <link rel="alternate" hreflang="x-default" href="<?= site_e($alternateEsUrl) ?>">
    <script type="application/ld+json"><?= json_encode($businessSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <link rel="icon" href="<?= site_e($basePrefix . $siteFavicon) ?>">
    <link rel="apple-touch-icon" href="<?= site_e($basePrefix . $siteFavicon) ?>">
    <link rel="stylesheet" href="<?= $basePrefix ?>css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>
<body>

<header class="site-header">
    <div class="container header-inner">
        <a href="<?= site_e($homeHref) ?>" class="logo">
            <span class="logo-mark">
                <img src="<?= site_e($basePrefix . $siteLogo) ?>" alt="<?= site_e(site_setting('site.name', 'AMS Legal Solutions')) ?>">
            </span>
            <span class="logo-copy">
                <span class="logo-location"><?= site_e(site_setting_language('site.location', 'Tegucigalpa · Honduras')) ?></span>
            </span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-navigation" aria-label="<?= $text('Abrir menú', 'Open menu') ?>">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <nav class="main-nav" id="main-navigation" aria-label="<?= $text('Navegación principal', 'Main navigation') ?>">
            <ul>
                <li><a href="<?= site_e('index.php' . $englishQuery) ?>" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>"><?= $text('Inicio', 'Home') ?></a></li>
                <li><a href="<?= site_e('servicios.php' . $englishQuery) ?>" class="<?= $currentPage === 'servicios.php' ? 'active' : '' ?>"><?= $text('Áreas', 'Practice Areas') ?></a></li>
                <li><a href="<?= site_e('sobre_la_firma.php' . $englishQuery) ?>" class="<?= $currentPage === 'sobre_la_firma.php' ? 'active' : '' ?>"><?= $text('Firma', 'Firm') ?></a></li>
                <li><a href="<?= site_e('equipo.php' . $englishQuery) ?>" class="<?= $currentPage === 'equipo.php' ? 'active' : '' ?>"><?= $text('Abogados', 'Lawyers') ?></a></li>
                <li class="mobile-nav-cta"><a href="<?= site_e($headerCtaUrl) ?>"><?= site_e(site_setting_language('header.cta_label', $text('Agendar cita', 'Schedule a meeting'))) ?></a></li>
            </ul>
        </nav>
        <div class="language-switch header-language" aria-label="<?= $text('Idioma', 'Language') ?>">
            <a href="<?= site_e($spanishLanguageHref) ?>" lang="es" hreflang="es"<?= !$isEnglish ? ' aria-current="true"' : '' ?>>ES</a>
            <span aria-hidden="true">|</span>
            <a href="<?= site_e($englishLanguageHref) ?>" lang="en" hreflang="en"<?= $isEnglish ? ' aria-current="true"' : '' ?>>EN</a>
        </div>
        <a href="<?= site_e($isEnglish ? 'contacto.php' . $englishQuery : $headerCtaUrl) ?>" class="header-cta"><?= site_e(site_setting_language('header.cta_label', $text('Agendar cita', 'Schedule a meeting'))) ?></a>
    </div>
</header>

<main>
