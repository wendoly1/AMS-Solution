<?php require 'includes/header.php'; ?>
<?php $services = site_services(); ?>

<section class="bg-dark areas-intro" id="top">
    <div class="container">
        <span class="overline"><?= site_text('Áreas de práctica', 'Practice areas') ?></span>
        <h1><?= site_e(site_setting_language('services.intro_title', site_text('Seis especialidades, un mismo estándar de exigencia.', 'Six specialties, one standard of excellence.'))) ?></h1>
        <p><?= site_e(site_setting_language('services.intro_text', site_text('Cada área cuenta con un equipo dedicado y experiencia acreditada ante tribunales, entidades regulatorias y contrapartes en Honduras y la región.', 'Each area has a dedicated team with experience before courts, regulatory entities and counterparties in Honduras and the region.'))) ?></p>
        <div class="area-pills">
            <?php foreach ($services as $service): ?>
                <a href="#<?= site_e($service['slug']) ?>"><?= site_e(site_language() === 'en' ? (($service['name_en'] ?? '') ?: $service['name']) : $service['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php foreach ($services as $index => $service): ?>
<section class="bg-dark area-block" id="<?= site_e($service['slug']) ?>">
    <div class="container area-block-inner">
        <div><span class="area-num"><?= sprintf('%02d', $index + 1) ?></span></div>
        <div class="area-content">
            <h2><?= site_e(site_language() === 'en' ? (($service['name_en'] ?? '') ?: $service['name']) : $service['name']) ?></h2>
            <p><?= site_e(site_language() === 'en' ? (($service['description_en'] ?? '') ?: $service['description']) : $service['description']) ?></p>
            <div class="area-columns">
                <div>
                    <div class="area-list-label"><?= site_text('Servicios que ofrecemos', 'Services we provide') ?></div>
                    <?php $serviceItems = site_language() === 'en' ? (($service['services_en'] ?? []) ?: ($service['services'] ?? [])) : ($service['services'] ?? []); ?>
                    <?php foreach ($serviceItems as $item): ?><div class="area-list-item"><?= site_e($item) ?></div><?php endforeach; ?>
                </div>
                <div>
                    <div class="area-list-label"><?= site_text('Cómo trabajamos', 'How we work') ?></div>
                    <?php $stepItems = site_language() === 'en' ? (($service['steps_en'] ?? []) ?: ($service['steps'] ?? [])) : ($service['steps'] ?? []); ?>
                    <?php foreach ($stepItems as $stepIndex => $step): ?><div class="area-list-item"><span class="step"><?= sprintf('%02d', $stepIndex + 1) ?></span><?= site_e($step) ?></div><?php endforeach; ?>
                </div>
            </div>
            <div class="area-cta-row"><a href="contacto.php" class="area-consult-btn"><?= site_text('Consultar sobre', 'Ask about') ?> <?= site_e(site_language() === 'en' ? (($service['name_en'] ?? '') ?: $service['name']) : $service['name']) ?></a></div>
        </div>
    </div>
</section>
<?php endforeach; ?>

<section class="areas-final-cta">
    <div class="container">
        <span class="overline"><?= site_text('Consulta inicial', 'Initial consultation') ?></span>
        <h2><?= site_text('¿No sabes qué área corresponde a tu caso?', 'Do not know which area applies to your matter?') ?></h2>
        <p><?= site_text('Cuéntanos brevemente tu situación y te orientaremos hacia el equipo adecuado.', 'Tell us briefly about your situation and we will direct you to the appropriate team.') ?></p>
        <a href="contacto.php" class="btn btn-dark"><?= site_text('Agendar consulta', 'Schedule a consultation') ?></a>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
