<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MailerTest extends TestCase
{
    public function test_zeptomail_sends_the_message(): void
    {
        config(['mail.mailers.zeptomail.token' => 'Zoho-enczapikey abc', 'mail.from' => ['address' => 'no-reply@app.test', 'name' => 'App']]);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['message' => 'OK'], 201)]);

        Mail::mailer('zeptomail')->raw('Hello', fn ($m) => $m->to('ada@example.com')->subject('Hi'));

        Http::assertSent(fn (Request $r) => $r->url() === 'https://cpaas.zoho.com/v1.1/email'
            && $r->header('Authorization') === ['Zoho-enczapikey abc']
            && $r['from'] === ['address' => 'no-reply@app.test', 'name' => 'App']
            && $r['to'] === [['email_address' => ['address' => 'ada@example.com']]]
            && $r['subject'] === 'Hi' && $r['textbody'] === 'Hello');
    }

    #[DataProvider('mailers')]
    public function test_each_mailer_can_be_built(string $mailer): void
    {
        config([
            'services.resend.key' => 'x', 'services.postmark.key' => 'x', 'services.postmark.token' => 'x',
            'services.mailgun.secret' => 'x', 'services.mailgun.domain' => 'x.test',
        ]);

        $this->assertNotNull(Mail::mailer($mailer)->getSymfonyTransport());
    }

    public static function mailers(): array
    {
        return [['smtp'], ['resend'], ['zeptomail'], ['postmark'], ['mailgun']];
    }
}
