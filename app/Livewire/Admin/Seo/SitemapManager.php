<?php

namespace App\Livewire\Admin\Seo;

use App\Services\Seo\SitemapService;
use Livewire\Component;

class SitemapManager extends Component
{
    public string $statusMessage = '';

    public string $statusType = 'success';

    public bool $enabled = true;

    public function mount(SitemapService $sitemap): void
    {
        $this->enabled = $sitemap->isEnabled();
    }

    public function regenerate(SitemapService $sitemap): void
    {
        try {
            $meta = $sitemap->regenerate();
            $count = (int) ($meta['url_count'] ?? 0);
            $this->flash('نقشه سایت با موفقیت به‌روزرسانی شد ('.$count.' آدرس).', 'success');
        } catch (\Throwable $e) {
            report($e);
            $this->flash('تولید نقشه سایت با خطا مواجه شد. لطفاً دوباره تلاش کنید.', 'danger');
        }
    }

    public function toggleEnabled(SitemapService $sitemap): void
    {
        $this->enabled = ! $this->enabled;
        $sitemap->setEnabled($this->enabled);

        $this->flash(
            $this->enabled ? 'نقشه سایت فعال شد و برای خزنده‌ها در دسترس است.' : 'نقشه سایت غیرفعال شد.',
            'success'
        );
    }

    public function render(SitemapService $sitemap)
    {
        // بدون probe داخلی برای جلوگیری از درخواست بازگشتی در تست/لوکال
        $status = $sitemap->status(probeHttp: false);
        $status['enabled'] = $this->enabled;

        $previewXml = null;
        if ($status['file_exists']) {
            $previewXml = $sitemap->xmlContents();
        }

        return view('livewire.admin.seo.sitemap-manager', [
            'status' => $status,
            'previewXml' => $previewXml,
            'previewEntries' => $sitemap->previewEntries(80),
            'downloadUrl' => route('admin.sitemap.download'),
        ])->layout('admin.layouts.master', [
            'title' => 'نقشه سایت',
        ]);
    }

    private function flash(string $message, string $type): void
    {
        $this->statusMessage = $message;
        $this->statusType = $type;
    }
}
