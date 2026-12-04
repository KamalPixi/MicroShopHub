<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class ResendTransport extends AbstractTransport
{
    public function __construct(private string $key)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->key === '') {
            throw new TransportException('Configure RESEND_API_KEY before sending through Resend.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $addresses = fn (array $items) => array_map(fn (Address $address) => $address->toString(), $items);
        $payload = array_filter([
            'from' => ($email->getFrom()[0] ?? $message->getEnvelope()->getSender())->toString(),
            'to' => $addresses($email->getTo()),
            'cc' => $addresses($email->getCc()),
            'bcc' => $addresses($email->getBcc()),
            'reply_to' => $addresses($email->getReplyTo()),
            'subject' => $email->getSubject(),
            'html' => $email->getHtmlBody(),
            'text' => $email->getTextBody(),
            'attachments' => array_map(fn ($file) => array_filter([
                'filename' => $file->getFilename(),
                'content' => base64_encode($file->getBody()),
                'content_id' => $file->getDisposition() === 'inline' ? $file->getContentId() : null,
            ]), $email->getAttachments()),
        ], fn ($value) => $value !== null && $value !== []);

        try {
            $response = Http::withToken($this->key)->acceptJson()->connectTimeout(3)->timeout(10)
                ->post('https://api.resend.com/emails', $payload);
        } catch (ConnectionException) {
            throw new TransportException('Could not connect to Resend.');
        }

        if (! $response->successful() || ! is_string($response->json('id'))) {
            throw new TransportException('Resend did not accept the email (HTTP '.$response->status().').');
        }

        $message->setMessageId($response->json('id'));
    }

    public function __toString(): string
    {
        return 'resend+https';
    }
}
