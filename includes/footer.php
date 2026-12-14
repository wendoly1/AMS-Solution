<?php
$language = site_language();
$isEnglish = $language === 'en';
$prefix = $isEnglish ? '' : '';
$text = static fn (string $es, string $en): string => $isEnglish ? $en : $es;
$whatsappNumber = preg_replace('/\D/', '', site_setting_language('contact.whatsapp', '50489233205'));
$whatsappUrl = 'https://wa.me/' . ($whatsappNumber ?: '50489233205') . '?text=' . rawurlencode($text('Hola, deseo solicitar información sobre sus servicios legales.', 'Hello, I would like information about your legal services.'));
$footerPhone = site_setting_language('contact.phone', '+504 8923-3205');
$footerEmail = site_setting('contact.email', '');
$footerSocialLinks = site_social_links();
?>
</main>

<footer class="site-footer" id="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <span class="footer-logo"><?= site_e(site_setting('site.name', 'AMS Legal Solutions')) ?></span>
            <span class="footer-tagline"><?= site_e(site_setting_language('site.location', 'Tegucigalpa · Honduras')) ?></span>
            <p class="footer-desc"><?= site_e(site_setting_language('site.footer_description', $text('Asesoría jurídica integral para empresas y personas. Defendemos tus intereses con criterio y discreción.', 'Comprehensive legal advisory for businesses and individuals. We defend our clients interests with sound judgment and discretion.'))) ?></p>
        </div>
        <div class="footer-col">
            <h4><?= $text('Firma', 'Firm') ?></h4>
            <ul>
                <li><a href="<?= $prefix ?>sobre_la_firma.php"><?= $text('Sobre nosotros', 'About us') ?></a></li>
                <li><a href="<?= $prefix ?>equipo.php"><?= $text('Abogados', 'Lawyers') ?></a></li>
                <li><a href="<?= $prefix ?>contacto.php"><?= $text('Agendar cita', 'Schedule a meeting') ?></a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4><?= $text('Áreas', 'Practice areas') ?></h4>
            <ul>
                <?php
                $footerServices = site_setting('content.services', '') === ''
                    ? ($isEnglish
                        ? [['slug' => 'corporativo', 'name' => 'Corporate', 'name_en' => 'Corporate'], ['slug' => 'laboral', 'name' => 'Labor', 'name_en' => 'Labor'], ['slug' => 'penal', 'name' => 'Criminal', 'name_en' => 'Criminal'], ['slug' => 'familia', 'name' => 'Family', 'name_en' => 'Family']]
                        : [['slug' => 'corporativo', 'name' => 'Corporativo'], ['slug' => 'laboral', 'name' => 'Laboral'], ['slug' => 'penal', 'name' => 'Penal'], ['slug' => 'familia', 'name' => 'Familia']])
                    : array_slice(site_services(), 0, 4);
                foreach ($footerServices as $service): ?>
                <li><a href="servicios.php#<?= site_e($service['slug']) ?>"><?= site_e($isEnglish ? (($service['name_en'] ?? '') ?: $service['name']) : $service['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="footer-col">
            <h4><?= $text('Contacto', 'Contact') ?></h4>
            <ul>
                <li><a href="<?= site_e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $text('Enviar mensaje por WhatsApp al', 'Send a WhatsApp message to') ?> <?= site_e($footerPhone) ?>"><?= site_e($footerPhone) ?></a></li>
                <?php if ($footerEmail !== ''): ?><li><?= site_e($footerEmail) ?></li><?php endif ?>
                <li><span><?= site_e(site_setting_language('contact.address', 'Boulevard Morazán, Tegucigalpa, Honduras')) ?></span></li>
                <?php foreach (site_contact_links() as $label => $url): if (in_array($label, ['Facebook', 'Instagram', 'LinkedIn'], true)) continue; ?><li><a href="<?= site_e($url) ?>" target="_blank" rel="noopener noreferrer"><?= site_e($label) ?> ↗</a></li><?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <?php if ($footerSocialLinks): ?>
        <nav class="social-icon-links" aria-label="<?= $text('Redes sociales', 'Social media') ?>">
            <?php foreach ($footerSocialLinks as $label => $url): ?>
            <a href="<?= site_e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= site_e($label) ?>" title="<?= site_e($label) ?>">
                <?= site_social_icon($label) ?>
            </a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <span>&copy; <?= date('Y') ?> <?= site_e(site_setting('site.name', 'AMS Legal Solutions')) ?>. <?= $text('Todos los derechos reservados.', 'All rights reserved.') ?></span>
    </div>
</footer>

<a class="whatsapp-float" href="<?= site_e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $text('Abrir WhatsApp para solicitar información', 'Open WhatsApp to request information') ?>">
    <svg class="whatsapp-float-icon" viewBox="0 0 32 32" aria-hidden="true" focusable="false">
        <path d="M16.04 3C8.86 3 3 8.82 3 15.94c0 2.28.62 4.5 1.8 6.45L3 29l6.77-1.76a13.09 13.09 0 0 0 6.27 1.6C23.2 28.84 29 23 29 15.94S23.22 3 16.04 3zm7.63 18.31c-.33.92-1.92 1.75-2.67 1.86-.69.1-1.58.15-2.55-.16-.59-.18-1.34-.44-2.31-.86-4.06-1.75-6.71-5.83-6.91-6.1-.2-.27-1.65-2.18-1.65-4.16 0-1.98 1.05-2.95 1.42-3.36.37-.4.81-.5 1.08-.5h.78c.25.02.59-.09.92.69.33.79 1.13 2.75 1.23 2.95.1.19.16.42.03.68-.13.27-.2.43-.39.66-.2.24-.41.53-.59.71-.2.2-.4.41-.17.81.23.39 1.02 1.67 2.18 2.7 1.5 1.33 2.76 1.74 3.15 1.93.39.2.62.17.85-.1.23-.27.98-1.14 1.24-1.53.26-.39.52-.33.87-.2.36.13 2.26 1.06 2.65 1.25.39.19.65.29.75.45.1.16.1.92-.23 1.84z" fill="currentColor"/>
    </svg>
    <span>WhatsApp</span>
</a>

<script src="<?= $basePrefix ?>includes/js/script.js?v=<?= filemtime(__DIR__ . '/js/script.js') ?>"></script>
</body>
</html>
