<?php

namespace Tests\Feature;

use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_404_page_renders_with_status_and_brand_markup(): void
    {
        $response = $this->get('/__kpa_missing_page_for_error_test_xyz');

        $response->assertStatus(404);
        $response->assertSee('kpa-err--404', false);
        $response->assertSee('صفحه‌ای که دنبالش هستید پیدا نشد!', false);
        $response->assertSee('بازگشت به صفحه اصلی', false);
        $response->assertDontSee('vendor\\laravel', false);
    }

    public function test_403_page_renders_with_status_and_actions(): void
    {
        $response = $this->renderHttpError(403);

        $response->assertStatus(403);
        $response->assertSee('kpa-err--403', false);
        $response->assertSee('اجازه دسترسی به این صفحه را ندارید', false);
        $response->assertSee('بازگشت به صفحه اصلی', false);
    }

    public function test_419_page_renders_for_token_mismatch(): void
    {
        $response = $this->renderException(new TokenMismatchException('CSRF token mismatch.'));

        $response->assertStatus(419);
        $response->assertSee('kpa-err--419', false);
        $response->assertSee('نشست شما به پایان رسیده است', false);
        $response->assertSee('ورود مجدد', false);
    }

    public function test_500_page_hides_sensitive_details(): void
    {
        $response = $this->renderHttpError(500);

        $response->assertStatus(500);
        $response->assertSee('kpa-err--500', false);
        $response->assertSee('مشکلی در سرور رخ داده است', false);
        $response->assertSee('تلاش مجدد', false);
        $response->assertDontSee('stack trace', false);
        $response->assertDontSee(base_path('vendor'), false);
    }

    private function renderHttpError(int $code)
    {
        return $this->renderException(new HttpException($code));
    }

    private function renderException(\Throwable $exception)
    {
        $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);
        $request = request();
        $symfony = $handler->render($request, $exception);

        return $this->createTestResponse($symfony, $request);
    }
}
