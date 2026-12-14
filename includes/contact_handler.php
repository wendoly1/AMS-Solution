<?php

require_once __DIR__ . '/content.php';
$contactRecipient = trim(site_setting('contact.recipient_email', ''));

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (empty($_SESSION['contact_csrf'])) $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));

$mensaje = '';
$exito = false;
$formData = [
    'nombre' => '',
    'email' => '',
    'telefono' => '',
    'consulta' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals($_SESSION['contact_csrf'], $submittedCsrf)) {
        $mensaje = site_text('La sesión del formulario expiró. Actualiza la página e intenta nuevamente.', 'The form session expired. Refresh the page and try again.');
    }
    foreach ($formData as $campo => $valor) {
        $formData[$campo] = trim($_POST[$campo] ?? '');
    }

    $honeypot = trim($_POST['sitio_web'] ?? '');

    if ($mensaje !== '') {
    } elseif ($honeypot !== '') {
        $exito = true;
        $mensaje = site_text('¡Gracias! Hemos recibido tu solicitud y te contactaremos pronto.', 'Thank you! We received your request and will contact you soon.');
    } elseif ($formData['nombre'] === '' || $formData['email'] === '' || $formData['consulta'] === '') {
        $mensaje = site_text('Completa nombre, correo y descripción del asunto.', 'Complete your name, email and case description.');
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $mensaje = site_text('El correo electrónico no es válido.', 'The email address is invalid.');
    } else {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $attemptKey = 'contact_attempt_' . hash('sha256', $ip);
        $attempt = $_SESSION[$attemptKey] ?? ['count' => 0, 'reset' => time() + 600];
        if (time() > (int) $attempt['reset']) $attempt = ['count' => 0, 'reset' => time() + 600];
        if ((int) $attempt['count'] >= 5) {
            $mensaje = site_text('Has enviado demasiadas solicitudes. Intenta nuevamente en unos minutos.', 'Too many requests. Please try again in a few minutes.');
        } else {
        $attempt['count']++;
        $_SESSION[$attemptKey] = $attempt;
        $contactoGuardado = false;
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO contactos (nombre, email, telefono, consulta, creado_en)
                 VALUES (:nombre, :email, :telefono, :consulta, NOW())'
            );
            $stmt->execute([
                ':nombre' => $formData['nombre'],
                ':email' => $formData['email'],
                ':telefono' => $formData['telefono'],
                ':consulta' => $formData['consulta'],
            ]);
            $contactoGuardado = true;
        } catch (Throwable $error) {
            error_log('No se pudo guardar el contacto: ' . $error->getMessage());
        }

        $nombreSeguro = preg_replace('/[\r\n]+/', ' ', $formData['nombre']);
        $asunto = 'Nueva solicitud de contacto - AMS Legal Solutions';
        $cuerpo = implode("\r\n", [
            'Nueva solicitud recibida desde el sitio web',
            '',
            'Nombre: ' . $nombreSeguro,
            'Correo: ' . $formData['email'],
            'Teléfono: ' . ($formData['telefono'] !== '' ? $formData['telefono'] : 'No indicado'),
            '',
            'Consulta:',
            $formData['consulta'],
            '',
            'Enviado: ' . date('d/m/Y H:i'),
        ]);

        $correoEnviado = false;
        if (filter_var($contactRecipient, FILTER_VALIDATE_EMAIL)) {
            $correoEnviado = false;
            // SMTP must be implemented by environment configuration. The inbox remains the source of truth.
            $smtpConfigFile = dirname(__DIR__) . '/config/smtp.local.php';
            $smtp = is_file($smtpConfigFile) ? require $smtpConfigFile : [];
            if (is_array($smtp) && !empty($smtp['host']) && !empty($smtp['user']) && array_key_exists('pass', $smtp)) {
                // Host SMTP delivery is isolated in a private include when credentials are configured.
                $smtpSender = is_file(dirname(__DIR__) . '/config/send_smtp.php') ? dirname(__DIR__) . '/config/send_smtp.php' : '';
                if ($smtpSender !== '') {
                    try { $correoEnviado = (require $smtpSender)($smtp, $contactRecipient, $asunto, $cuerpo, $formData['email'], $nombreSeguro); }
                    catch (Throwable $error) { error_log('No se pudo entregar el correo mediante SMTP.'); }
                }
            }
        }

        if ($contactoGuardado) {
            $exito = true;
            $mensaje = $correoEnviado
                ? site_text('¡Gracias! Hemos recibido tu solicitud. Te responderemos en menos de 24 horas.', 'Thank you! We received your request. We will respond within 24 hours.')
                : site_text('¡Gracias! Hemos recibido tu solicitud en nuestra bandeja. Te responderemos en menos de 24 horas.', 'Thank you! We received your request in our inbox. We will respond within 24 hours.');
            $formData = array_fill_keys(array_keys($formData), '');
        } else {
            error_log('No se pudo guardar la solicitud de contacto.');
            $mensaje = site_text('No pudimos guardar tu solicitud en este momento. Inténtalo nuevamente.', 'We could not save your request right now. Please try again.');
        }
        }
    }
}
