<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/**
 * Minimal SMTP client (AUTH LOGIN + STARTTLS). No external dependencies.
 */
final class SmtpClient
{
    private const TIMEOUT = 25;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $encryption,
        private readonly string $username,
        private readonly string $password,
    ) {
    }

    /**
     * @param array{
     *   to: string,
     *   to_name?: string,
     *   subject: string,
     *   html: string,
     *   text: string,
     *   from_email: string,
     *   from_name: string,
     *   reply_to?: string|null
     * } $message
     */
    public function send(array $message): void
    {
        $to = trim((string)($message['to'] ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid recipient email.');
        }

        $fromEmail = trim((string)($message['from_email'] ?? ''));
        if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Invalid from email.');
        }

        $socket = $this->connect();
        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO ' . $this->clientHost(), [250]);

            if ($this->encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Could not enable TLS.');
                }
                $this->command($socket, 'EHLO ' . $this->clientHost(), [250]);
            }

            if ($this->username !== '') {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($this->username), [334]);
                $this->command($socket, base64_encode($this->password), [235]);
            }

            $this->command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $body = $this->buildMime($message);
            $this->write($socket, $body);
            $this->write($socket, "\r\n.\r\n");
            $this->expect($socket, [250]);
            $this->command($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    /**
     * @return resource
     */
    private function connect()
    {
        $host = $this->host;
        $remote = $host . ':' . $this->port;
        if ($this->encryption === 'ssl') {
            $remote = 'ssl://' . $remote;
        }

        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'allow_self_signed' => false,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $remote,
            $errno,
            $errstr,
            self::TIMEOUT,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!is_resource($socket)) {
            throw new RuntimeException('SMTP connect failed: ' . ($errstr !== '' ? $errstr : ('code ' . $errno)));
        }

        stream_set_timeout($socket, self::TIMEOUT);

        return $socket;
    }

    /**
     * @param array<string, mixed> $message
     */
    private function buildMime(array $message): string
    {
        $fromEmail = (string)$message['from_email'];
        $fromName = trim((string)($message['from_name'] ?? ''));
        $to = (string)$message['to'];
        $toName = trim((string)($message['to_name'] ?? ''));
        $subject = (string)$message['subject'];
        $html = (string)$message['html'];
        $text = (string)$message['text'];
        $replyTo = trim((string)($message['reply_to'] ?? ''));

        $boundary = 'bnd_' . bin2hex(random_bytes(12));
        $date = gmdate('D, d M Y H:i:s') . ' +0000';
        $messageId = '<' . bin2hex(random_bytes(16)) . '@' . preg_replace('/[^a-z0-9.-]/i', '', $this->host) . '>';

        $fromHeader = $fromName !== ''
            ? $this->encodeHeader($fromName) . ' <' . $fromEmail . '>'
            : $fromEmail;
        $toHeader = $toName !== ''
            ? $this->encodeHeader($toName) . ' <' . $to . '>'
            : $to;

        $lines = [
            'Date: ' . $date,
            'Message-ID: ' . $messageId,
            'From: ' . $fromHeader,
            'To: ' . $toHeader,
            'Subject: ' . $this->encodeHeader($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $lines[] = 'Reply-To: ' . $replyTo;
        }

        $body = implode("\r\n", $lines) . "\r\n\r\n";
        $body .= '--' . $boundary . "\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($text)) . "\r\n";
        $body .= '--' . $boundary . "\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($html)) . "\r\n";
        $body .= '--' . $boundary . "--\r\n";

        return $this->dotStuff($body);
    }

    private function encodeHeader(string $value): string
    {
        if (preg_match('/^[\x20-\x7E]+$/', $value)) {
            return $value;
        }

        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    private function dotStuff(string $body): string
    {
        $lines = preg_split("/\r\n|\n|\r/", $body) ?: [];
        $out = [];
        foreach ($lines as $line) {
            if (str_starts_with($line, '.')) {
                $line = '.' . $line;
            }
            $out[] = $line;
        }

        return implode("\r\n", $out);
    }

    private function clientHost(): string
    {
        $host = gethostname();
        if (is_string($host) && $host !== '') {
            return $host;
        }

        return 'localhost';
    }

    /**
     * @param resource $socket
     * @param list<int> $codes
     */
    private function command($socket, string $line, array $codes): void
    {
        $this->write($socket, $line . "\r\n");
        $this->expect($socket, $codes);
    }

    /**
     * @param resource $socket
     */
    private function write($socket, string $data): void
    {
        $written = fwrite($socket, $data);
        if ($written === false) {
            throw new RuntimeException('SMTP write failed.');
        }
    }

    /**
     * @param resource $socket
     * @param list<int> $codes
     */
    private function expect($socket, array $codes): void
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }

        if ($response === '') {
            throw new RuntimeException('Empty SMTP response.');
        }

        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new RuntimeException('SMTP error ' . $code . ': ' . trim($response));
        }
    }
}