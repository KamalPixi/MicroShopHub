<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ResendTransportTest extends TestCase
{
    public function test_laravel_mailer_sends_raw_mail_through_resend(): void
    {
        config(['services.resend.key' => 'test-key', 'mail.from.address' => 'shop@example.test']);
        Http::preventStrayRequests();
        Http::fake(['https://api.resend.com/emails' => Http::response(['id' => 'resend-id'])]);

        Mail::mailer('resend')->raw('Your order was received.', fn ($mail) => $mail->to('buyer@example.test')->subject('Order confirmation'));

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['to'] === ['buyer@example.test']
            && $request['subject'] === 'Order confirmation'
            && $request['text'] === 'Your order was received.');
    }

    public function test_provider_failure_does_not_report_a_successful_send(): void
    {
        config(['services.resend.key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake(['https://api.resend.com/emails' => Http::response([], 422)]);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('HTTP 422');
        Mail::mailer('resend')->raw('Message', fn ($mail) => $mail->to('buyer@example.test')->subject('Test'));
    }
}
