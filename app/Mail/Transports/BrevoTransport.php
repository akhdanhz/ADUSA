<?php

namespace App\Mail\Transports;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class BrevoTransport extends AbstractTransport
{
    public function __construct(protected string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $from = $email->getFrom()[0] ?? null;
        $payload = [
            'sender' => array_filter([
                'email' => $from?->getAddress() ?? config('mail.from.address'),
                'name' => $from?->getName() ?: config('mail.from.name'),
            ]),
            'to' => $this->mapAddresses($email->getTo()),
            'subject' => $email->getSubject() ?? '',
        ];

        if ($cc = $this->mapAddresses($email->getCc())) {
            $payload['cc'] = $cc;
        }
        if ($bcc = $this->mapAddresses($email->getBcc())) {
            $payload['bcc'] = $bcc;
        }
        if ($replyTo = $email->getReplyTo()[0] ?? null) {
            $payload['replyTo'] = array_filter([
                'email' => $replyTo->getAddress(),
                'name' => $replyTo->getName(),
            ]);
        }
        if ($html = $email->getHtmlBody()) {
            $payload['htmlContent'] = $html;
        }
        if ($text = $email->getTextBody()) {
            $payload['textContent'] = $text;
        }

        $attachments = [];
        foreach ($email->getAttachments() as $attachment) {
            $attachments[] = [
                'name' => $attachment->getFilename() ?: 'attachment',
                'content' => base64_encode($attachment->getBody()),
            ];
        }
        if ($attachments !== []) {
            $payload['attachment'] = $attachments;
        }

        $response = Http::timeout(20)
            ->withHeaders([
                'api-key' => $this->apiKey,
                'accept' => 'application/json',
            ])
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if (!$response->successful()) {
            throw new RuntimeException('Brevo API error (' . $response->status() . '): ' . $response->body());
        }
    }

    /**
     * @param Address[] $addresses
     * @return array<int, array<string, string>>
     */
    protected function mapAddresses(array $addresses): array
    {
        return array_values(array_map(
            fn (Address $address) => array_filter([
                'email' => $address->getAddress(),
                'name' => $address->getName(),
            ]),
            $addresses
        ));
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
