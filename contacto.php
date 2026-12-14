<?php
require_once __DIR__ . '/includes/database.php';
require 'includes/contact_handler.php';

require 'includes/header.php';
?>

<section class="contact-section booking-section">
    <div class="container contact-grid booking-grid">
        <div class="contact-intro">
            <span class="overline"><?= site_text('Contacto', 'Contact') ?></span>
            <h1><?= site_e(site_setting_language('contact.heading', site_text('Agenda tu consulta inicial.', 'Schedule your initial consultation.'))) ?></h1>
            <p><?= site_e(site_setting_language('contact.intro', site_text('Cuéntanos tu caso. Te responderemos con discreción y agendaremos una primera reunión sin compromiso.', 'Tell us about your matter. We will respond with discretion and arrange an initial meeting.'))) ?></p>

            <div class="contact-info-list">
                <div class="contact-info-item">
                    <span class="info-label"><?= site_text('Oficina', 'Office') ?></span>
                    <span class="info-value"><?= site_e(site_setting_language('contact.address', site_text('Boulevard Morazán, Tegucigalpa, Honduras', 'Boulevard Morazán, Tegucigalpa, Honduras'))) ?></span>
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

        <div class="contact-card booking-card">
            <?php if ($mensaje): ?>
                <div class="alert <?= $exito ? 'alert-success' : 'alert-error' ?>">
                    <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="contact-form">
                <input type="hidden" name="csrf" value="<?= site_e($_SESSION['contact_csrf'] ?? '') ?>">
                <div class="form-honeypot" aria-hidden="true">
                    <label for="sitio_web_contacto"><?= site_text('Sitio web', 'Website') ?></label>
                    <input type="text" id="sitio_web_contacto" name="sitio_web" tabindex="-1" autocomplete="off">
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
