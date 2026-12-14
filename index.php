<?php
require_once __DIR__ . '/includes/database.php';
require 'includes/contact_handler.php';

require 'includes/header.php';
?>

<section class="hero">
    <div class="hero-inner container">
        <span class="hero-ring r1" aria-hidden="true"></span>
        <span class="hero-ring r2" aria-hidden="true"></span>
        <div class="hero-grid reveal-group" data-stagger="0.22">
            <?php
            $heroDecorative = site_setting_language('home.anticipate', 'Anticípese.');
            $heroTitle = site_setting_language(
                'home.hero_title',
                site_text('Estrategia legal en tus decisiones más importantes.', 'Legal strategy for your most important decisions.')
            );
            ?>
            <div class="hero-decorative" aria-hidden="true"><?= site_e($heroDecorative) ?></div>
            <?php if (site_language() === 'en'): ?>
            <h1 class="hero-headline">
                <span class="hero-title-line">Legal strategy for</span>
                <span class="hero-title-line"><span class="accent-gold">your</span> most</span>
                <span class="hero-title-line"><em>important decisions.</em></span>
            </h1>
            <?php else: ?>
            <h1 class="hero-headline">
                <span class="hero-title-line">Estrategia legal en tus</span>
                <span class="hero-title-line"><span class="accent-gold">decisiones</span> más</span>
                <span class="hero-title-line"><em>importantes.</em></span>
            </h1>
            <?php endif; ?>
            <div class="hero-cta-row">
                <?php
                $savedHeroDescription = trim(site_setting_language(
                    'home.hero_description',
                    site_text(
                        'Somos un bufete de abogados y firma legal en Tegucigalpa. Brindamos asesoría legal corporativa, laboral, civil y representación para empresas y personas en Honduras.',
                        'We are a law firm in Tegucigalpa providing corporate, labor and civil counsel and legal representation for businesses and individuals in Honduras.'
                    )
                ));
                $heroDescription = site_text(
                    'Somos un bufete de abogados y firma legal en Tegucigalpa. Brindamos asesoría legal corporativa, laboral, civil y representación para empresas y personas en Honduras.',
                    'We are a law firm in Tegucigalpa providing corporate, labor and civil counsel and legal representation for businesses and individuals in Honduras.'
                );
                if ($savedHeroDescription === '') {
                    $savedHeroDescription = $heroDescription;
                }
                ?>
                <p><?= site_e($savedHeroDescription) ?></p>
                <div class="hero-actions">
                    <a href="<?= site_e(site_button_url('home.primary_url', '#contacto')) ?>" class="btn btn-light"><?= site_e(site_setting_language('home.primary_label', site_text('Solicitar consulta →', 'Request a consultation →'))) ?></a>
                    <a href="<?= site_e(site_button_url('home.secondary_url', '#areas')) ?>" class="btn btn-outline-light"><?= site_e(site_setting_language('home.secondary_label', site_text('Ver áreas', 'View practice areas'))) ?></a>
                </div>
            </div>
        </div>
    </div>
    <div class="container">
        <?php
        $homeStats = site_stats();
        ?>
        <div class="stats-grid">
            <?php foreach ($homeStats as $stat): ?>
                <div class="stat-block">
                    <span class="stat-number" data-count="<?= site_e((string) ($stat['value'] ?? '0')) ?>" data-suffix="<?= site_e((string) ($stat['suffix'] ?? '')) ?>"><?= site_e((string) ($stat['value'] ?? '0')) ?><?= site_e((string) ($stat['suffix'] ?? '')) ?></span>
                    <span class="stat-label"><?= site_e(site_language() === 'en' ? (($stat['title_en'] ?? '') ?: ($stat['title'] ?? '')) : ($stat['title'] ?? '')) ?></span>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>

<section class="bg-dark practice-section" id="areas">
    <div class="container">
        <div class="practice-header reveal">
            <div>
                <span class="overline"><?= site_text('Áreas de práctica', 'Practice areas') ?></span>
                <h2><?= site_e(site_setting_language('home.services_title', site_text('Especialidades de la firma', 'Firm practice areas'))) ?></h2>
            </div>
            <p><?= site_e(site_setting_language('home.services_text', site_text('Seis áreas de práctica con equipos dedicados, cada una respaldada por años de experiencia ante tribunales hondureños.', 'Six practice areas with dedicated teams, supported by experience before Honduran courts.'))) ?></p>
        </div>
        <div class="practice-list reveal-group">
            <?php foreach (site_services() as $index => $service): ?>
            <a href="servicios.php#<?= site_e($service['slug']) ?>" class="practice-row">
                <span class="practice-num"><?= sprintf('%02d', $index + 1) ?></span>
                <span class="practice-name"><?= site_e(site_language() === 'en' ? (($service['name_en'] ?? '') ?: $service['name']) : $service['name']) ?></span>
                <span class="practice-desc"><?= site_e(site_language() === 'en' ? (($service['summary_en'] ?? '') ?: $service['summary']) : $service['summary']) ?></span>
                <span class="practice-arrow">→</span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="about-section" id="firma">
    <div class="container about-grid reveal-group">
        <div class="about-photo">
            <img src="<?= site_e((site_language() === 'en' ? '../' : '') . site_media('site.office_image', 'img/ams-office-reception.jpg')) ?>" alt="<?= site_text('Recepción de las oficinas de AMS Legal', 'Reception at the AMS Legal office') ?>">
        
        </div>
        <div class="about-text">
            <span class="overline"><?= site_text('Sobre la firma', 'About the firm') ?></span>
            <h2><?= site_e(site_setting_language('home.about_title', site_text('Un despacho construido sobre la confianza y los resultados.', 'A law firm built on trust and results.'))) ?></h2>
            <p><?= site_e(site_setting_language('home.about_p1', site_text('AMS Legal Solutions nace en Tegucigalpa con una convicción: la excelencia jurídica también se mide por la cercanía. Acompañamos a empresas y familias en cada decisión, con una mirada estratégica y profundamente ética.', 'AMS Legal Solutions was founded in Tegucigalpa with a clear conviction: legal excellence is also measured by closeness. We advise businesses and families with strategic vision and strong ethics.'))) ?></p>
            <p><?= site_e(site_setting_language('home.about_p2', site_text('Como despacho de abogados en Tegucigalpa, combinamos experiencia litigiosa, visión de negocio y un compromiso cercano con cada cliente.', 'As a law firm in Tegucigalpa, we combine litigation experience, business insight and a close commitment to every client.'))) ?></p>
            <div class="values-trio">
                <div class="values-trio-item">
                    <div class="num"><?= site_text('Ética', 'Integrity') ?></div>
                    <div class="label"><?= site_text('Por principio', 'By principle') ?></div>
                </div>
                <div class="values-trio-item">
                    <div class="num"><?= site_text('Rigor', 'Rigor') ?></div>
                    <div class="label"><?= site_text('En cada caso', 'In every case') ?></div>
                </div>
                <div class="values-trio-item">
                    <div class="num"><?= site_text('Cercanía', 'Closeness') ?></div>
                    <div class="label"><?= site_text('Con cada cliente', 'With every client') ?></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="bg-dark">
    <div class="container">
        <div class="team-section-header reveal">
            <div>
                <span class="overline"><?= site_text('El equipo', 'The team') ?></span>
                <h2><?= site_e(site_setting_language('home.team_title', site_text('Abogados que te representan', 'Lawyers who represent you'))) ?></h2>
            </div>
            <a href="equipo.php" class="view-all"><?= site_text('Ver todo el equipo', 'View the full team') ?></a>
        </div>
        <div class="team-grid reveal-group<?= count(site_team()) === 2 ? ' team-grid-two' : '' ?>">
            <?php foreach (site_team() as $member): ?>
            <a href="equipo.php#<?= site_e($member['slug']) ?>" class="team-card team-card-link">
                <div class="team-photo-wrap"><img src="<?= site_e((site_language() === 'en' ? '../' : '') . site_media_url($member['image'])) ?>" alt="<?= site_e(site_language() === 'en' ? (($member['name_en'] ?? '') ?: $member['name']) : $member['name']) ?>"></div>
                <h3><?= site_e(site_language() === 'en' ? (($member['name_en'] ?? '') ?: $member['name']) : $member['name']) ?></h3>
                <p class="team-role"><?= site_e(site_language() === 'en' ? (($member['role_en'] ?? '') ?: $member['role']) : $member['role']) ?></p>
                <p class="team-area"><?= site_e(site_language() === 'en' ? (($member['area_en'] ?? '') ?: $member['area']) : $member['area']) ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="contact-section" id="contacto">
    <div class="container contact-grid reveal-group">
        <div class="contact-intro">
            <span class="overline"><?= site_text('Contacto', 'Contact') ?></span>
            <h2><?= site_e(site_setting_language('contact.heading', site_text('Agenda tu consulta inicial.', 'Schedule your initial consultation.'))) ?></h2>
            <p><?= site_e(site_setting_language('contact.intro', site_text('Cuéntanos tu caso. Te responderemos con discreción y agendaremos una primera reunión sin compromiso.', 'Tell us about your matter. We will respond with discretion and arrange an initial meeting.'))) ?></p>

            <div class="contact-info-list">
                <div class="contact-info-item">
                    <span class="info-label"><?= site_text('Oficina', 'Office') ?></span>
                    <span class="info-value"><?= site_e(site_setting_language('contact.address', 'Boulevard Morazán, Tegucigalpa, Honduras')) ?></span>
                </div>
                <div class="contact-info-item">
                    <span class="info-label"><?= site_text('Teléfono', 'Phone') ?></span>
                    <?php
                    $pagePhone = site_setting_language('contact.phone', '+504 8923-3205');
                    $pageWhatsapp = preg_replace('/\D/', '', site_setting_language('contact.whatsapp', '50489233205'));
                    $pageWhatsappUrl = 'https://wa.me/' . ($pageWhatsapp ?: '50489233205') . '?text=' . rawurlencode(site_text('Hola, deseo solicitar información sobre sus servicios legales.', 'Hello, I would like information about your legal services.'));
                    ?>
                    <span class="info-value"><a href="<?= site_e($pageWhatsappUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= site_text('Enviar mensaje por WhatsApp al', 'Send a WhatsApp message to') ?> <?= site_e($pagePhone) ?>"><?= site_e($pagePhone) ?></a></span>
                </div>
                <div class="contact-info-item">
                    <span class="info-label"><?= site_text('Correo', 'Email') ?></span>
                    <?php $contactEmail = site_setting('contact.email', ''); ?>
                    <span class="info-value"><?= $contactEmail !== '' ? site_e($contactEmail) : site_text('Correo pendiente de configurar', 'Email pending configuration') ?></span>
                </div>
                <div class="contact-info-item">
                    <span class="info-label"><?= site_text('Horario', 'Office hours') ?></span>
                    <span class="info-value"><?= site_e(site_setting_language('contact.hours', site_text('Lunes a viernes · 8:00 – 17:00', 'Monday to Friday · 8:00 AM – 5:00 PM'))) ?></span>
                </div>
                <?php foreach (site_contact_links() as $label => $url): if (in_array($label, ['Facebook', 'Instagram', 'LinkedIn'], true)) continue; ?><div class="contact-info-item"><span class="info-label"><?= site_e($label) ?></span><a class="info-value" href="<?= site_e($url) ?>" target="_blank" rel="noopener noreferrer"><?= site_e($label) ?> ↗</a></div><?php endforeach; ?>
                <?php $pageSocialLinks = site_social_links(); if ($pageSocialLinks): ?>
                <div class="contact-info-item">
                    <span class="info-label"><?= site_text('Redes sociales', 'Social media') ?></span>
                    <nav class="social-icon-links" aria-label="<?= site_text('Redes sociales', 'Social media') ?>">
                        <?php foreach ($pageSocialLinks as $label => $url): ?><a href="<?= site_e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= site_e($label) ?>" title="<?= site_e($label) ?>"><?= site_social_icon($label) ?></a><?php endforeach; ?>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="contact-card">
            <?php if ($mensaje): ?>
                <div class="alert <?= $exito ? 'alert-success' : 'alert-error' ?>">
                    <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php#contacto" class="contact-form">
                <input type="hidden" name="csrf" value="<?= site_e($_SESSION['contact_csrf'] ?? '') ?>">
                <div class="form-honeypot" aria-hidden="true">
                    <label for="sitio_web_inicio"><?= site_text('Sitio web', 'Website') ?></label>
                    <input type="text" id="sitio_web_inicio" name="sitio_web" tabindex="-1" autocomplete="off">
                </div>
                <div class="form-field">
                    <label for="nombre"><?= site_text('Nombre completo', 'Full name') ?></label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($formData['nombre'], ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-field">
                        <label for="email"><?= site_text('Correo', 'Email') ?></label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($formData['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="form-field">
                        <label for="telefono"><?= site_text('Teléfono', 'Phone') ?></label>
                        <input type="tel" id="telefono" name="telefono" value="<?= htmlspecialchars($formData['telefono'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="form-field">
                    <label for="consulta"><?= site_text('Breve descripción del asunto', 'Brief description of the matter') ?></label>
                    <textarea id="consulta" name="consulta" rows="5" required><?= htmlspecialchars($formData['consulta'], ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <p class="response-time"><?= site_text('Respondemos en menos de 24 horas.', 'We respond within 24 hours.') ?></p>

                <button type="submit" class="btn btn-dark btn-block"><?= site_text('Enviar solicitud', 'Send request') ?></button>
            </form>
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
