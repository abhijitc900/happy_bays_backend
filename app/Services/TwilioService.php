<?php

namespace App\Services;

use Twilio\Rest\Client;

class TwilioService
{
    protected $client;

    public function __construct()
    {
        $this->client = new Client(
            config('services.twilio.sid'),
            config('services.twilio.token')
        );
    }

    public function sendSms($to, $message, $from=null)
    {
        $from = $from??config('services.twilio.from');
        return $this->client->messages->create($to, [
            'from' => $from,
            'body' => $message,
        ]);
    }
}