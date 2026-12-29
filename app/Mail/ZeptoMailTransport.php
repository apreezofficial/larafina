<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/** Sends through Zoho ZeptoMail's HTTP API. Attachments are not supported. */
class ZeptoMailTransport extends AbstractTransport
{
    public function __construct(private ?string $token, private string $url)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (! $this->token) {
            throw new RuntimeException('Set ZEPTOMAIL_TOKEN in your .env file.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        if ($email->getAttachments() !== []) {
            throw new RuntimeException('The ZeptoMail mailer does not send attachments.');
        }

        $address = fn (Address $a) => array_filter(['address' => $a->getAddress(), 'name' => $a->getName()]);
        $recipients = fn (array $list) => array_map(fn (Address $a) => ['email_address' => $address($a)], $list);

        // The token is shown in ZeptoMail with or without this prefix.
        $token = preg_replace('/^Zoho-enczapikey\s+/i', '', $this->token);

        Http::withHeaders(['Authorization' => "Zoho-enczapikey {$token}"])
            ->acceptJson()
            ->timeout(20)
            ->post($this->url, array_filter([
                'from' => $address($email->getFrom()[0]),
                'to' => $recipients($email->getTo()),
                'cc' => $recipients($email->getCc()),
                'bcc' => $recipients($email->getBcc()),
                'reply_to' => array_map($address, $email->getReplyTo()),
                'subject' => $email->getSubject(),
                'htmlbody' => $email->getHtmlBody(),
                'textbody' => $email->getTextBody(),
            ]))
            ->throw();
    }

    public function __toString(): string
    {
        return 'zeptomail';
    }
}
