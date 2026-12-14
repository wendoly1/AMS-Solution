<?php require 'includes/header.php'; ?>
<?php $team = site_team(); ?>

<section class="bg-dark firma-hero team-hero">
    <span class="firma-hero-ring" aria-hidden="true"></span>
    <div class="container">
        <span class="overline"><?= site_text('El equipo', 'The team') ?></span>
        <h1><?= site_e(site_setting_language('team.intro_title', site_text('Abogados que te representan.', 'Lawyers who represent you.'))) ?></h1>
        <p><?= site_e(site_setting_language('team.intro_text', site_text('Un equipo multidisciplinario con experiencia acreditada ante tribunales, entidades regulatorias y contrapartes en Honduras y la región.', 'A multidisciplinary team with experience before courts, regulatory entities and counterparties in Honduras and the region.'))) ?></p>
    </div>
</section>

<section class="bg-dark team-grid-page">
    <div class="container team-grid team-grid-bios<?= count($team) === 2 ? ' team-grid-two' : '' ?>">
        <?php foreach ($team as $member): ?>
        <div class="team-card" id="<?= site_e($member['slug']) ?>">
            <div class="team-photo-wrap"><img src="<?= site_e((site_language() === 'en' ? '../' : '') . site_media_url($member['image'])) ?>" alt="<?= site_e(site_language() === 'en' ? (($member['name_en'] ?? '') ?: $member['name']) : $member['name']) ?>"></div>
            <h3><?= site_e(site_language() === 'en' ? (($member['name_en'] ?? '') ?: $member['name']) : $member['name']) ?></h3>
            <p class="team-role"><?= site_e(site_language() === 'en' ? (($member['role_en'] ?? '') ?: $member['role']) : $member['role']) ?></p>
            <p class="team-area"><?= site_e(site_language() === 'en' ? (($member['area_en'] ?? '') ?: $member['area']) : $member['area']) ?></p>
            <p class="team-bio"><?= site_e(site_language() === 'en' ? (($member['bio_en'] ?? '') ?: $member['bio']) : $member['bio']) ?></p>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="bg-dark firma-cta-final border-top-hairline">
    <div class="container firma-cta-row">
        <div><h2><?= site_text('¿Necesitas hablar con un abogado?', 'Do you need to speak with a lawyer?') ?></h2><p><?= site_text('Agenda una consulta inicial sin compromiso.', 'Schedule an initial consultation with no obligation.') ?></p></div>
        <a href="contacto.php" class="btn btn-light"><?= site_text('Agendar cita', 'Schedule a meeting') ?> →</a>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
