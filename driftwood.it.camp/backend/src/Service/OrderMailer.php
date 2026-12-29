<?php

namespace App\Service;

class OrderMailer
{
    private const TO = 'ivanov.vladimir.v@yandex.ru';

    /**
     * @param list<array{product: \App\Entity\Product, qty: int, sum: int}> $lines
     */
    public function send(string $contact, array $lines, int $total): bool
    {
        $body = $this->body($contact, $lines, $total);
        $subject = 'Заказ Driftwood на '.$total.' ₽';
        $replyTo = filter_var($contact, FILTER_VALIDATE_EMAIL) ? $contact : null;
        $sent = $this->sendMail($subject, $body, $replyTo)
            || $this->sendMx($subject, $body, $replyTo);
        $this->store($body.($sent ? "\n\nПисьмо отправлено.\n" : "\n\nПисьмо не ушло.\n"));

        return $sent;
    }

    /**
     * @param list<array{product: \App\Entity\Product, qty: int, sum: int}> $lines
     */
    private function body(string $contact, array $lines, int $total): string
    {
        $rows = [];
        foreach ($lines as $line) {
            $product = $line['product'];
            $rows[] = sprintf(
                '«%s» x %d - %d ₽',
                $product->getName(),
                $line['qty'],
                $line['sum'],
            );
        }

        return implode("\n", [
            'Новый заказ с driftwood.it.camp',
            '',
            'Контакт: '.$contact,
            '',
            ...$rows,
            '',
            'Итого: '.$total.' ₽',
        ]);
    }

    private function store(string $body): void
    {
        $dir = dirname(__DIR__, 2).'/var/orders';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }

        file_put_contents(
            $dir.'/'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.txt',
            $body."\n",
        );
    }

    private function sendMail(string $subject, string $body, ?string $replyTo): bool
    {
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: Driftwood <noreply@driftwood.it.camp>',
        ];
        if ($replyTo) {
            $headers[] = 'Reply-To: '.$replyTo;
        }

        return @mail(self::TO, '=?UTF-8?B?'.base64_encode($subject).'?=', $body, implode("\r\n", $headers));
    }

    private function sendMx(string $subject, string $body, ?string $replyTo): bool
    {
        $hosts = [];
        if (getmxrr('yandex.ru', $hosts) && $hosts) {
            $host = $hosts[0];
        } else {
            $host = 'mx.yandex.ru';
        }

        $fp = @fsockopen($host, 25, $errno, $errstr, 3);
        if (!$fp) {
            return false;
        }

        stream_set_timeout($fp, 3);
        try {
            if (!$this->expect($fp, 220)) {
                return false;
            }
            $this->cmd($fp, 'EHLO driftwood.it.camp');
            if (!$this->expect($fp, 250)) {
                return false;
            }
            $this->cmd($fp, 'MAIL FROM:<noreply@driftwood.it.camp>');
            if (!$this->expect($fp, 250)) {
                return false;
            }
            $this->cmd($fp, 'RCPT TO:<'.self::TO.'>');
            if (!$this->expect($fp, 250)) {
                return false;
            }
            $this->cmd($fp, 'DATA');
            if (!$this->expect($fp, 354)) {
                return false;
            }

            $headers = [
                'From: Driftwood <noreply@driftwood.it.camp>',
                'To: <'.self::TO.'>',
                'Subject: =?UTF-8?B?'.base64_encode($subject).'?=',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Date: '.date('r'),
            ];
            if ($replyTo) {
                $headers[] = 'Reply-To: '.$replyTo;
            }

            $data = implode("\r\n", $headers)."\r\n\r\n".$this->dotStuff($body)."\r\n.";
            fwrite($fp, $data."\r\n");
            if (!$this->expect($fp, 250)) {
                return false;
            }
            $this->cmd($fp, 'QUIT');

            return true;
        } finally {
            fclose($fp);
        }
    }

    /** @param resource $fp */
    private function cmd($fp, string $command): void
    {
        fwrite($fp, $command."\r\n");
    }

    /** @param resource $fp */
    private function expect($fp, int $code): bool
    {
        $reply = '';
        while (($line = fgets($fp, 512)) !== false) {
            $reply .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }

        return str_starts_with($reply, (string) $code);
    }

    private function dotStuff(string $body): string
    {
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        $lines = explode("\n", $body);
        foreach ($lines as &$line) {
            if (str_starts_with($line, '.')) {
                $line = '.'.$line;
            }
        }

        return implode("\r\n", $lines);
    }
}
