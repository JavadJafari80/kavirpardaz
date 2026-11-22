<?php

namespace Tests\Feature\Sms;

use App\Services\Sms\SmsSender;
use App\Services\Sms\SmsSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsIrProviderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sms.enabled' => true,
            'sms.default' => SmsSettings::PROVIDER_SMSIR,
            'sms.smsir.api_key' => 'test-api-key',
            'sms.smsir.line_number' => '30001234567890',
        ]);
    }

    public function test_bulk_send_succeeds(): void
    {
        Http::fake([
            'api.sms.ir/*' => Http::response([
                'status' => 1,
                'message' => 'موفق',
                'data' => [
                    'packId' => 55,
                    'messageIds' => [101],
                    'cost' => 1,
                ],
            ], 200),
        ]);

        $result = app(SmsSender::class)->send('09121234567', 'سلام تست');

        $this->assertTrue($result->success);
        $this->assertSame('55', $result->messageId);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/send/bulk')
                && $request->hasHeader('x-api-key', 'test-api-key')
                && $request['mobiles'][0] === '09121234567';
        });
    }

    public function test_verify_send_succeeds(): void
    {
        Http::fake([
            'api.sms.ir/*' => Http::response([
                'status' => 1,
                'message' => 'موفق',
                'data' => [
                    'messageId' => 89545112,
                    'cost' => 1.0,
                ],
            ], 200),
        ]);

        $result = app(SmsSender::class)->sendVerify('09121234567', 100000, [
            ['name' => 'Code', 'value' => '12345'],
        ]);

        $this->assertTrue($result->success);
        $this->assertSame('89545112', $result->messageId);
    }

    public function test_disabled_sms_does_not_call_provider(): void
    {
        config(['sms.enabled' => false]);
        Http::fake();

        $result = app(SmsSender::class)->send('09121234567', 'تست');

        $this->assertFalse($result->success);
        Http::assertNothingSent();
    }
}
