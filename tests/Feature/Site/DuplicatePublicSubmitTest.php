<?php

namespace Tests\Feature\Site;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Packages\Customers\Models\Lead;
use Tests\TestCase;

class DuplicatePublicSubmitTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_second_identical_post_does_not_create_another_lead(): void
    {
        $payload = [
            'name' => 'آزمایش تماس',
            'email' => 'contact-once@example.com',
            'phone' => '09120000000',
            'company' => '',
            'subject' => 'درخواست تست',
            'message' => 'این پیام فقط یک بار باید ثبت شود.',
            'service_type' => 'support',
        ];

        $this->post(route('contact.store'), $payload)->assertRedirect();
        $this->post(route('contact.store'), $payload)->assertRedirect();

        $this->assertSame(1, Lead::query()->where('email', 'contact-once@example.com')->count());
    }

    public function test_newsletter_second_identical_post_does_not_create_another_lead(): void
    {
        $payload = ['email' => 'news-once@example.com'];

        $this->from(route('home'))->post(route('newsletter.store'), $payload)->assertRedirect();
        $this->from(route('home'))->post(route('newsletter.store'), $payload)->assertRedirect();

        $this->assertSame(1, Lead::query()->where('email', 'news-once@example.com')->count());
    }
}
