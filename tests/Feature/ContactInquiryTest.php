<?php

namespace Tests\Feature;

use App\Mail\ContactInquiryReceived;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactInquiryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.recaptcha.secret_key' => 'test-secret']);
        $this->app['url']->forceRootUrl('http://localhost');
    }

    public function test_contact_email_renders_the_inquiry_message(): void
    {
        $mail = new ContactInquiryReceived(
            full_name: 'Taylor Example',
            email: 'taylor@example.com',
            phone: null,
            service: null,
            inquiryMessage: 'Please tell me about your car wash services.',
        );

        $this->assertStringContainsString(
            'Please tell me about your car wash services.',
            $mail->render(),
        );
    }

    public function test_contact_form_is_emailed_after_recaptcha_verification(): void
    {
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);
        Mail::fake();

        $this->postJson('/api/v1/contact-requests', [
            'full_name' => 'Taylor Example',
            'email' => 'taylor@example.com',
            'phone' => '+1 (403) 555-0123',
            'service' => 'Touchless Automatic Car Wash',
            'message' => 'Please tell me about your car wash services.',
            'g-recaptcha-response' => 'valid-token',
        ])->assertCreated()
            ->assertJsonPath('success', true);

        Mail::assertSent(ContactInquiryReceived::class, function (ContactInquiryReceived $mail): bool {
            return collect($mail->to)->contains(fn (array $recipient): bool => $recipient['address'] === 'booking@detailingportal.ca')
                && $mail->full_name === 'Taylor Example'
                && $mail->email === 'taylor@example.com'
                && $mail->phone === '+1 (403) 555-0123'
                && $mail->service === 'Touchless Automatic Car Wash'
                && $mail->inquiryMessage === 'Please tell me about your car wash services.';
        });

        Http::assertSent(fn ($request) => $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
            && $request['secret'] === 'test-secret'
            && $request['response'] === 'valid-token'
        );
    }

    public function test_contact_form_can_be_sent_without_optional_fields(): void
    {
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => true]),
        ]);
        Mail::fake();

        $this->postJson('/api/v1/contact-requests', [
            'full_name' => 'Taylor Example',
            'email' => 'taylor@example.com',
            'message' => 'Please tell me about your car wash services.',
            'g-recaptcha-response' => 'valid-token',
        ])->assertCreated();

        Mail::assertSent(ContactInquiryReceived::class, function (ContactInquiryReceived $mail): bool {
            return $mail->phone === null && $mail->service === null;
        });
    }

    public function test_contact_form_validates_all_fields(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/contact-requests', [
            'full_name' => str_repeat('a', 151),
            'email' => 'not-an-email',
            'phone' => '123',
            'service' => str_repeat('s', 151),
            'message' => 'short',
            'g-recaptcha-response' => 'token',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'full_name',
                'email',
                'phone',
                'service',
                'message',
            ]);

        Mail::assertNothingSent();
    }

    public function test_required_fields_and_unsuccessful_recaptcha_are_rejected(): void
    {
        Http::fake([
            'www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false]),
        ]);
        Mail::fake();

        $this->postJson('/api/v1/contact-requests', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'full_name',
                'email',
                'message',
                'g-recaptcha-response',
            ]);

        $this->postJson('/api/v1/contact-requests', [
            'full_name' => 'Taylor Example',
            'email' => 'taylor@example.com',
            'message' => 'Please tell me about your car wash services.',
            'g-recaptcha-response' => 'invalid-token',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['g-recaptcha-response']);

        Mail::assertNothingSent();
    }
}
