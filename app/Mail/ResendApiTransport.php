<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

// Kirim email lewat API https Resend (port 443), karena provider internet memblokir port SMTP
class ResendApiTransport extends AbstractTransport
{
    public function __construct(private string $key)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $fmt = fn (Address $a) => $a->getName() ? sprintf('%s <%s>', $a->getName(), $a->getAddress()) : $a->getAddress();

        $payload = array_filter([
            'from' => $fmt($email->getFrom()[0]),
            'to' => array_map($fmt, $email->getTo()),
            'cc' => array_map($fmt, $email->getCc()) ?: null,
            'bcc' => array_map($fmt, $email->getBcc()) ?: null,
            'reply_to' => array_map($fmt, $email->getReplyTo()) ?: null,
            'subject' => $email->getSubject(),
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
        ]);

        $res = Http::withToken($this->key)->acceptJson()->timeout(15)->post('https://api.resend.com/emails', $payload);
        if (! $res->successful()) {
            throw new \RuntimeException('Resend gagal ('.$res->status().'): '.mb_substr($res->body(), 0, 300));
        }
    }

    public function __toString(): string
    {
        return 'resend-api';
    }
}
