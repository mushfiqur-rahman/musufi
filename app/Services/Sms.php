<?php

namespace App\Services;

use App\Enums\Service;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Sends text messages through the company chosen in config/services.php. To use
 * another company, add a case here.
 */
class Sms
{
    /** A key from Admin > Connections is used instead of the one in .env. */
    public function __construct(Connections $connections)
    {
        if ($connections->isReady(Service::Sms)) {
            config(['services.sms' => ['driver' => 'sms.net.bd', 'key' => $connections->get(Service::Sms, 'key')]]);
        }
    }

    /** False hides sign-in by mobile code. "log" writes messages to a file, so it is never used on the live shop. */
    public function isReady(): bool
    {
        return match (config('services.sms.driver')) {
            'log' => ! app()->isProduction(),
            'sms.net.bd' => filled(config('services.sms.key')),
            default => false,
        };
    }

    /** @param  string  $phone  Like 01712345678. */
    public function send(string $phone, string $text): void
    {
        if (! $this->isReady()) {
            throw new RuntimeException('SMS is not set up.');
        }
        if (config('services.sms.driver') === 'log') {
            Log::info("SMS to {$phone}: {$text}");

            return;
        }

        // https://www.alpha.net.bd/SMS/API: error 0 means it was accepted.
        $answer = Http::asForm()->timeout(10)->post('https://api.sms.net.bd/sendsms', [
            'api_key' => config('services.sms.key'),
            'to' => '88'.$phone,
            'msg' => $text,
        ])->throw();
        if ((string) $answer->json('error') !== '0') {
            throw new RuntimeException('The SMS company refused the message, error '.json_encode($answer->json('error')).'.');
        }
    }
}
