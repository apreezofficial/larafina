<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class Sms
{
    /** @param string $to international format, e.g. +2348012345678 */
    public function send(string $to, string $message): void
    {
        match (config('sms.driver')) {
            'termii' => $this->termii($to, $message),
            'twilio' => $this->twilio($to, $message),
            'log' => $this->log($to, $message),
            default => throw new RuntimeException('Unknown SMS_DRIVER.'),
        };
    }

    private function termii(string $to, string $message): void
    {
        Http::acceptJson()->timeout(20)->post(rtrim($this->config('termii.url'), '/').'/api/sms/send', [
            'api_key' => $this->config('termii.key'),
            'to' => ltrim($to, '+'),
            'from' => $this->config('termii.sender'),
            'sms' => $message,
            'type' => 'plain',
            'channel' => 'dnd', // their route for one-time codes
        ])->throw();
    }

    private function twilio(string $to, string $message): void
    {
        $sid = $this->config('twilio.sid');

        Http::withBasicAuth($sid, $this->config('twilio.token'))->asForm()->timeout(20)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To' => $to,
                'From' => $this->config('twilio.from'),
                'Body' => $message,
            ])->throw();
    }

    private function log(string $to, string $message): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Set SMS_DRIVER to termii or twilio. The log driver would leak codes.');
        }

        Log::info("SMS to {$to}: {$message}");
    }

    private function config(string $key): string
    {
        return config("sms.{$key}") ?: throw new RuntimeException("Set sms.{$key} in your .env file.");
    }
}
