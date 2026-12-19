<?php
declare(strict_types=1);

/**
 * Send a plain-text UTF-8 email through the configured SMTP server.
 *
 * Returns true once the server has accepted the message, false on any failure,
 * so the caller can roll back its own changes and choose the public message.
 * The reason is written to the PHP error log without the recipient, the content,
 * the credentials or the raw server reply.
 */
function send_mail(string $to, string $subject, #[\SensitiveParameter] string $body): bool
{
    try {
        $config = mail_config();
        smtp_deliver($config, $to, mail_message($config, $to, $subject, $body));
        return true;
    } catch (MailException $exception) {
        error_log('[mail] ' . $exception->getMessage());
        return false;
    }
}

/** The message is written to the log: never put addresses, content or secrets in it. */
class MailException extends RuntimeException
{
}

/**
 * Read the settings from mail.local.php (ignored by git). An environment variable
 * such as MAIL_HOST takes priority over the matching key in the file.
 */
function mail_config(): array
{
    $config = [
        'host' => '',
        'port' => '587',
        'encryption' => 'tls',
        'username' => '',
        'password' => '',
        'from_address' => '',
        'from_name' => 'Quản lý giảng đường',
    ];
    $file = __DIR__ . '/mail.local.php';
    $local = is_file($file) ? require $file : [];
    if (!is_array($local)) {
        throw new MailException('Configuration: mail.local.php must return an array.');
    }
    foreach ($config as $key => $default) {
        $environment = getenv('MAIL_' . strtoupper($key));
        $value = (string) ($environment !== false ? $environment : ($local[$key] ?? $default));
        // The password is used exactly as written: a space may be part of it.
        $config[$key] = $key === 'password' ? $value : trim($value);
    }

    if ($config['host'] === '') {
        throw new MailException('Configuration: host is missing. See final-api/README.md.');
    }
    if (!ctype_digit($config['port']) || (int) $config['port'] < 1 || (int) $config['port'] > 65535) {
        throw new MailException('Configuration: port must be between 1 and 65535.');
    }
    if (!in_array($config['encryption'], ['tls', 'ssl', 'none'], true)) {
        throw new MailException('Configuration: encryption must be tls, ssl or none.');
    }
    if ($config['encryption'] === 'none' && $config['username'] !== '') {
        throw new MailException('Configuration: refusing to send credentials without encryption.');
    }
    if (filter_var($config['from_address'], FILTER_VALIDATE_EMAIL) === false) {
        throw new MailException('Configuration: from_address is not a valid email.');
    }
    return $config;
}

/** Build the headers and the body. Base64 keeps Vietnamese text and long lines intact. */
function mail_message(array $config, string $to, string $subject, #[\SensitiveParameter] string $body): string
{
    if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
        throw new MailException('Message: the recipient is not a valid email.');
    }
    // A line break here would let user input add its own headers.
    if (preg_match('/[\r\n]/', $subject . $config['from_name'])) {
        throw new MailException('Message: the subject and from_name must be a single line.');
    }

    $domain = substr(strrchr($config['from_address'], '@'), 1);
    $headers = [
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
        'From: ' . mail_from_header($config['from_name'], $config['from_address']),
        'To: <' . $to . '>',
        'Subject: ' . mail_encode_header($subject),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=utf-8',
        'Content-Transfer-Encoding: base64',
    ];
    $body = preg_replace('/\r\n|\r|\n/', "\r\n", $body);
    return implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($body));
}

/** The From value: "name <address>", or only "<address>" when from_name is empty. */
function mail_from_header(string $name, string $address): string
{
    return $name === '' ? "<$address>" : mail_encode_header($name) . "\r\n <$address>";
}

/** Encode header text as RFC 2047 words. 36 bytes keep each line, with its field name, under 76 characters. */
function mail_encode_header(string $text): string
{
    $words = [];
    for ($offset = 0; $offset < strlen($text); $offset += strlen($part)) {
        // mb_strcut never cuts through the middle of a UTF-8 character.
        $part = mb_strcut($text, $offset, 36, 'UTF-8');
        $words[] = '=?UTF-8?B?' . base64_encode($part) . '?=';
    }
    return implode("\r\n ", $words);
}

/** Deliver one message. Port 587 normally uses tls (STARTTLS), port 465 uses ssl. */
function smtp_deliver(#[\SensitiveParameter] array $config, string $to, #[\SensitiveParameter] string $message): void
{
    $scheme = $config['encryption'] === 'ssl' ? 'ssl' : 'tcp';
    // The certificate is checked against this host name, also after STARTTLS.
    $context = stream_context_create(['ssl' => ['peer_name' => $config['host']]]);
    $socket = @stream_socket_client(
        "$scheme://{$config['host']}:{$config['port']}",
        $errorCode,
        $errorMessage,
        10,
        STREAM_CLIENT_CONNECT,
        $context
    );
    if ($socket === false) {
        throw new MailException("Connect: could not reach the SMTP server (error $errorCode).");
    }

    try {
        stream_set_timeout($socket, 15);
        smtp_expect($socket, 'Greeting', 220);
        smtp_command($socket, 'EHLO', 'EHLO localhost', 250);
        if ($config['encryption'] === 'tls') {
            smtp_command($socket, 'STARTTLS', 'STARTTLS', 220);
            if (@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                throw new MailException('STARTTLS: the secure connection could not be established.');
            }
            smtp_command($socket, 'EHLO', 'EHLO localhost', 250);
        }
        if ($config['username'] !== '') {
            smtp_command($socket, 'AUTH', 'AUTH LOGIN', 334);
            smtp_command($socket, 'AUTH username', base64_encode($config['username']), 334);
            smtp_command($socket, 'AUTH password', base64_encode($config['password']), 235);
        }
        smtp_command($socket, 'MAIL FROM', "MAIL FROM:<{$config['from_address']}>", 250);
        smtp_command($socket, 'RCPT TO', "RCPT TO:<$to>", 250);
        smtp_command($socket, 'DATA', 'DATA', 354);
        // No dot-stuffing needed: no header or base64 line starts with a dot.
        smtp_command($socket, 'Message', $message . '.', 250);
        // The message is accepted at this point, so the reply to QUIT does not matter.
        @fwrite($socket, "QUIT\r\n");
    } finally {
        fclose($socket);
    }
}

function smtp_command($socket, string $step, #[\SensitiveParameter] string $line, int $expected): void
{
    smtp_write($socket, $step, $line . "\r\n");
    smtp_expect($socket, $step, $expected);
}

/** Write all of $data. Over TLS one fwrite() may send only part of a long message. */
function smtp_write($socket, string $step, #[\SensitiveParameter] string $data): void
{
    for ($sent = 0, $length = strlen($data); $sent < $length; $sent += $written) {
        $written = @fwrite($socket, substr($data, $sent));
        // 0 means the write timed out (stream_set_timeout), false that the socket is closed.
        if ($written === false || $written === 0) {
            throw new MailException("$step: the connection was lost.");
        }
    }
}

/** Read one reply, which may span several lines ("250-..." and then "250 ..."). */
function smtp_expect($socket, string $step, int $expected): void
{
    do {
        $line = smtp_read_line($socket, $step);
    } while (isset($line[3]) && $line[3] === '-');

    $code = (int) substr($line, 0, 3);
    if ($code !== $expected) {
        throw new MailException("$step: the SMTP server replied $code instead of $expected.");
    }
}

/**
 * Read one whole reply line, even one longer than a single fgets() buffer, so a
 * long line is never split and its tail mistaken for the next reply code.
 * RFC 5321 limits a reply line to 512 bytes; 64 KB only guards against a broken server.
 */
function smtp_read_line($socket, string $step): string
{
    $line = '';
    do {
        $chunk = @fgets($socket, 4096);
        if ($chunk === false) {
            throw new MailException("$step: no reply from the SMTP server.");
        }
        $line .= $chunk;
        if (strlen($line) > 65536) {
            throw new MailException("$step: the SMTP server sent a reply line that is too long.");
        }
    } while (!str_ends_with($line, "\n"));
    return $line;
}
