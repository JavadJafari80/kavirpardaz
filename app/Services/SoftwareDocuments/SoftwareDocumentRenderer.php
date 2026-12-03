<?php

namespace App\Services\SoftwareDocuments;

use Packages\Sales\Models\Order;
use Packages\Sales\Models\Quote;
use App\Support\SoftwareDocuments\DefaultTemplateSettings;
use App\Support\SoftwareDocuments\SoftwareDocumentData;
use App\Support\SoftwareDocuments\SoftwareDocumentType;
use Illuminate\Support\Facades\Storage;

class SoftwareDocumentRenderer
{
    public function __construct(
        protected SoftwareDocumentDataBuilder $builder,
        protected SoftwareDocumentTemplateService $templates,
        protected SoftwareDocumentPdfService $pdf,
    ) {}

    public function resolveTypeFor(Quote|Order $document): string
    {
        if ($document instanceof Quote) {
            return SoftwareDocumentType::PROFORMA;
        }

        return $this->builder->resolveOrderDocumentType($document);
    }

    /**
     * @return array{settings: array, version: int, type: string}
     */
    public function captureSnapshot(Quote|Order $document): array
    {
        $type = $this->resolveTypeFor($document);
        $template = $this->templates->getOrCreate($type);

        if (! $template->is_published) {
            $template = $this->templates->publish($type);
        }

        return [
            'type' => $type,
            'version' => (int) $template->version,
            'settings' => $template->settingsMerged(),
        ];
    }

    public function ensureSnapshot(Quote|Order $document): Quote|Order
    {
        if (! empty($document->document_template_snapshot)) {
            return $document;
        }

        $snap = $this->captureSnapshot($document);
        $document->forceFill([
            'document_template_type' => $snap['type'],
            'document_template_version' => $snap['version'],
            'document_template_snapshot' => $snap['settings'],
        ])->save();

        return $document->fresh();
    }

    /**
     * @param  'path'|'data'|'url'  $assetMode  path=mPDF، data/url=مرورگر
     */
    public function buildViewModel(
        Quote|Order|null $document = null,
        ?string $forceType = null,
        ?array $overrideSettings = null,
        bool $demo = false,
        string $assetMode = 'data'
    ): array {
        if ($demo || ! $document) {
            $type = $forceType ?: SoftwareDocumentType::PROFORMA;
            $data = $this->builder->demo($type);
            $settings = $overrideSettings
                ? array_replace_recursive(DefaultTemplateSettings::for($type), $overrideSettings)
                : $this->templates->resolveSettingsForDocument($type);
        } else {
            $document = $this->ensureSnapshot($document);
            $type = $forceType ?: ($document->document_template_type ?: $this->resolveTypeFor($document));
            $data = $document instanceof Quote
                ? $this->builder->fromQuote($document)
                : $this->builder->fromOrder($document);

            $settings = $overrideSettings
                ? array_replace_recursive(DefaultTemplateSettings::for($type), $overrideSettings)
                : $this->templates->resolveSettingsForDocument(
                    $type,
                    is_array($document->document_template_snapshot) ? $document->document_template_snapshot : null,
                    $document->document_template_version
                );
        }

        // Seller always comes from template settings (branding), not financial DTO.
        $seller = $settings['seller'] ?? [];
        $dataArray = $data->toArray();
        $dataArray['seller'] = $seller;
        $dataArray['document_type'] = $type;

        return [
            'type' => $type,
            'settings' => $settings,
            'data' => $dataArray,
            'assets' => $this->resolveAssets($settings, $assetMode),
            'visible_sections' => $this->visibleSections($settings),
            'visible_columns' => $settings['columns'] ?? [],
            'buyer_fields' => $settings['buyer_fields'] ?? [],
        ];
    }

    public function renderHtml(
        Quote|Order|null $document = null,
        ?string $forceType = null,
        ?array $overrideSettings = null,
        bool $demo = false,
        string $assetMode = 'data'
    ): string {
        $vm = $this->buildViewModel($document, $forceType, $overrideSettings, $demo, $assetMode);

        return view('software-docs.document', $vm)->render();
    }

    public function downloadPdf(Quote|Order $document, bool $inline = false): \Symfony\Component\HttpFoundation\Response
    {
        $document = $this->ensureSnapshot($document);
        // مسیر فایل برای mPDF — base64 باعث عبور از pcre.backtrack_limit می‌شود
        $html = $this->renderHtml($document, assetMode: 'path');
        $serial = $document instanceof Quote
            ? ($document->quote_number ?: $document->id)
            : ($document->order_number ?: $document->id);
        $type = $document->document_template_type ?: $this->resolveTypeFor($document);
        $filename = ($type === SoftwareDocumentType::INVOICE ? 'invoice' : 'proforma').'-'.$serial.'.pdf';

        return $inline
            ? $this->pdf->htmlToInlinePdf($html, $filename)
            : $this->pdf->htmlToPdf($html, $filename);
    }

    public function previewPdf(string $type, ?array $settings = null): \Symfony\Component\HttpFoundation\Response
    {
        $html = $this->renderHtml(null, $type, $settings, true, 'path');

        return $this->pdf->htmlToInlinePdf($html, 'preview-'.$type.'.pdf');
    }

    public function previewHtml(string $type, ?array $settings = null): string
    {
        return $this->renderHtml(null, $type, $settings, true, 'data');
    }

    /**
     * @return array<int, array{key: string, visible: bool}>
     */
    protected function visibleSections(array $settings): array
    {
        return collect($settings['sections'] ?? [])
            ->filter(fn ($s) => ($s['visible'] ?? true) === true)
            ->values()
            ->all();
    }

    /**
     * @param  'path'|'data'|'url'  $mode
     * @return array{logo:?string, stamp:?string, signature:?string}
     */
    protected function resolveAssets(array $settings, string $mode = 'data'): array
    {
        $branding = $settings['branding'] ?? [];

        return [
            'logo' => $this->resolveImageSrc($branding['logo_path'] ?? null, $mode),
            'stamp' => $this->resolveImageSrc($branding['stamp_path'] ?? null, $mode),
            'signature' => $this->resolveImageSrc($branding['signature_path'] ?? null, $mode),
        ];
    }

    protected function resolveImageSrc(?string $path, string $mode = 'data'): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'data:') || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $absolute = $this->absoluteStoragePath($path);
        if (! $absolute || ! is_readable($absolute)) {
            return null;
        }

        if ($mode === 'path') {
            // mPDF روی ویندوز با اسلش جلو بهتر کار می‌کند
            return str_replace('\\', '/', $absolute);
        }

        if ($mode === 'url') {
            $publicFile = public_path('storage/'.ltrim(str_replace('\\', '/', $path), '/'));
            if (is_file($publicFile)) {
                return asset('storage/'.ltrim($path, '/'));
            }
        }

        $mime = @mime_content_type($absolute) ?: 'image/png';
        if (! str_starts_with($mime, 'image/')) {
            $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml',
                default => 'image/png',
            };
        }

        $binary = @file_get_contents($absolute);
        if ($binary === false || $binary === '') {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($binary);
    }

    protected function absoluteStoragePath(string $path): ?string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->path($path);
        }

        // مسیرهای ذخیره‌شده قدیمی یا بدون prefix
        foreach ([$path, 'software-docs/'.$path] as $candidate) {
            $full = storage_path('app/public/'.$candidate);
            if (is_file($full)) {
                return $full;
            }
        }

        $public = public_path($path);
        if (is_file($public)) {
            return $public;
        }

        $linked = public_path('storage/'.$path);
        if (is_file($linked)) {
            return $linked;
        }

        return null;
    }
}
