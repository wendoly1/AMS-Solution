<?php require 'includes/header.php'; ?>

<section class="bg-dark firma-hero">
    <span class="firma-hero-ring" aria-hidden="true"></span>
    <div class="container">
        <span class="overline"><?= site_text('Sobre la firma', 'About the firm') ?></span>
        <h1><?= site_e(site_setting_language('firm.hero_title', site_text('Un despacho construido sobre la confianza y los resultados.', 'A law firm built on trust and results.'))) ?></h1>
        <p><?= site_e(site_setting_language('firm.hero_text', site_text('Más de 10 años de experiencia acompañando a empresas y familias en Tegucigalpa con cercanía y criterio.', 'More than 10 years of experience advising companies and families in Tegucigalpa with closeness and sound judgment.'))) ?></p>
    </div>
</section>

<section class="bg-dark firma-history">
    <div class="container about-grid">
        <div class="firma-history-photo">
            <img src="<?= site_e((site_language() === 'en' ? '../' : '') . site_media('site.office_image', 'img/ams-office-reception.jpg')) ?>" alt="<?= site_text('Recepción de las oficinas de AMS Legal', 'Reception at the AMS Legal office') ?>">
        </div>
        <div class="firma-history-text">
            <span class="overline"><?= site_text('Nuestra historia', 'Our history') ?></span>
            <h2><?= site_e(site_setting_language('firm.experience', site_text('Más de 10 años de experiencia', 'More than 10 years of experience'))) ?></h2>
            <p><?= site_e(site_setting_language('firm.history_p1', site_text('AMS Legal Solutions nació con un grupo reducido de abogados decididos a ofrecer un servicio jurídico distinto: técnico, cercano y con visión de largo plazo. Hoy somos un equipo multidisciplinario que representa a empresas nacionales, inversionistas extranjeros y familias hondureñas.', 'AMS Legal Solutions began with a small group of lawyers committed to offering a different legal service: technical, approachable and focused on the long term. Today, we are a multidisciplinary team representing domestic companies, foreign investors and Honduran families.'))) ?></p>
            <p><?= site_e(site_setting_language('firm.history_p2', site_text('Cada caso —grande o pequeño— recibe la misma exigencia: entender a fondo, actuar con estrategia y comunicar con claridad en cada paso del proceso.', 'Every matter—large or small—receives the same standard: a thorough understanding, a strategic approach and clear communication throughout the process.'))) ?></p>
        </div>
    </div>
</section>

<?php
$firmStats = site_stats();
$firmValues = [];
$firmValueDefaults = site_language() === 'en' ? [
    ['Integrity', 'Integrity guides every recommendation and every appearance before courts.'],
    ['Rigor', 'Deep analysis and a clear strategy in every matter we handle.'],
    ['Closeness', 'Direct communication and real availability for every client.'],
    ['Results', 'We measure success by the real impact on those who trust us.'],
] : [
    ['Ética', 'La integridad guía cada consejo y cada actuación ante tribunales.'],
    ['Rigor', 'Análisis profundo y estrategia clara en cada asunto que tomamos.'],
    ['Cercanía', 'Comunicación directa y disponibilidad real con cada cliente.'],
    ['Resultados', 'Medimos nuestro éxito por el impacto real en quienes confían en nosotros.'],
];
foreach ($firmValueDefaults as $valueIndex => [$defaultName, $defaultDescription]) {
    $number = $valueIndex + 1;
    $firmValues[] = [
        'name' => site_setting_language('firm.value_' . $number . '_name', $defaultName),
        'description' => site_setting_language('firm.value_' . $number . '_description', $defaultDescription),
    ];
}
?>
<section class="bg-dark values-section">
    <div class="container">
        <span class="overline"><?= site_text('Nuestros valores', 'Our values') ?></span>
        <h2><?= site_e(site_setting_language('firm.values_title', site_text('Lo que guía cada decisión que tomamos', 'What guides every decision we make'))) ?></h2>
        <div class="values-lattice">
            <?php foreach ($firmValues as $valueIndex => $value): ?>
            <div class="value-cell">
                <div class="num"><?= sprintf('%02d', $valueIndex + 1) ?></div>
                <div class="title"><?= site_e($value['name']) ?></div>
                <p><?= site_e($value['description']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="bg-dark firma-stats-section" id="firma-stats">
    <div class="container">
        <div class="stats-grid">
            <?php foreach ($firmStats as $stat): ?>
            <div class="stat-block">
                <span class="stat-number" data-count="<?= site_e((string) ($stat['value'] ?? '0')) ?>" data-suffix="<?= site_e((string) ($stat['suffix'] ?? '')) ?>"><?= site_e((string) ($stat['value'] ?? '0')) ?><?= site_e((string) ($stat['suffix'] ?? '')) ?></span>
                <span class="stat-label"><?= site_e(site_language() === 'en' ? (($stat['title_en'] ?? '') ?: ($stat['title'] ?? '')) : ($stat['title'] ?? '')) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="bg-cream">
    <div class="firma-quote-wrap">
        <div class="firma-quote-text">&ldquo;<?= site_e(site_setting_language('firm.quote', site_text('Creemos que la excelencia jurídica se mide tanto por el resultado como por la confianza con que acompañamos cada decisión de nuestros clientes.', 'We believe legal excellence is measured both by results and by the trust with which we support every client decision.'))) ?>&rdquo;</div>
        <div class="firma-quote-attribution">— <?= site_e(site_setting_language('firm.quote_author', site_text('Socios fundadores, AMS Legal Solutions', 'Founding partners, AMS Legal Solutions'))) ?></div>
    </div>
</section>

<section class="bg-dark firma-cta-final">
    <div class="container firma-cta-row">
        <div>
            <h2><?= site_text('¿Quieres conocer a nuestro equipo?', 'Would you like to meet our team?') ?></h2>
            <p><?= site_text('Conoce a los abogados detrás de cada caso.', 'Meet the lawyers behind every case.') ?></p>
        </div>
        <a href="equipo.php" class="btn btn-light"><?= site_text('Ver abogados', 'View lawyers') ?> →</a>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
