<?php
return static function (array $smtp, string $recipient, string $subject, string $body, string $replyTo, string $replyName): bool {
    $host = trim((string) ($smtp['host'] ?? ''));
    $port = (int) ($smtp['port'] ?? 465);
    $user = trim((string) ($smtp['user'] ?? ''));
    $pass = (string) ($smtp['pass'] ?? '');
    $from = trim((string) ($smtp['from'] ?? $user));
    if ($host === '' || $user === '' || $pass === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) return false;

    $secure = strtolower((string) ($smtp['secure'] ?? 'ssl'));
    $remote = $secure === 'ssl' ? 'ssl://' . $host : $host;
    $socket = @fsockopen($remote, $port, $errno, $errstr, 15);
    if (!$socket) return false;

    $read = static function () use ($socket): string {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $response;
    };
    $send = static function (string $command) use ($socket): void {
        fwrite($socket, $command . "\r\n");
    };

    if (strpos($read(), '220') !== 0) { fclose($socket); return false; }
    $send('EHLO amslegalsolutions.local');
    $read();
    if ($secure === 'tls') {
        $send('STARTTLS');
        if (strpos($read(), '220') !== 0) { fclose($socket); return false; }
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { fclose($socket); return false; }
        $send('EHLO amslegalsolutions.local');
        $read();
    }
    $send('AUTH LOGIN');
    if (strpos($read(), '334') !== 0) { fclose($socket); return false; }
    $send(base64_encode($user));
    if (strpos($read(), '334') !== 0) { fclose($socket); return false; }
    $send(base64_encode($pass));
    if (strpos($read(), '235') !== 0) { fclose($socket); return false; }
    $send('MAIL FROM:<' . $from . '>');
    if (strpos($read(), '250') !== 0) { fclose($socket); return false; }
    $send('RCPT TO:<' . $recipient . '>');
    if (strpos($read(), '250') !== 0) { fclose($socket); return false; }
    $send('DATA');
    if (strpos($read(), '354') !== 0) { fclose($socket); return false; }
    $headers = [
        'From: AMS Legal Solutions <' . $from . '>',
        'To: <' . $recipient . '>',
        'Reply-To: ' . str_replace(["\r", "\n"], '', $replyName) . ' <' . str_replace(["\r", "\n"], '', $replyTo) . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    $message = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\r\n", "\n", $body);
    foreach (explode("\n", $message) as $line) {
        if (str_starts_with($line, '.')) $line = '.' . $line;
        fwrite($socket, $line . "\r\n");
    }
    $send('.');
    $ok = strpos($read(), '250') === 0;
    $send('QUIT');
    fread($socket, 512);
    fclose($socket);
    return $ok;
};
