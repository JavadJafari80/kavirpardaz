<?php

namespace Packages\Nfc\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Packages\Nfc\Models\NfcCard;
use Packages\Nfc\Models\NfcCardEvent;
use Packages\Nfc\Models\NfcCardSlugHistory;
use Packages\Nfc\Models\NfcCardVisit;
use Packages\Nfc\Services\NfcAssets;
use Packages\Nfc\Services\NfcQrService;
use Packages\Nfc\Services\NfcSettings;
use Packages\Nfc\Services\NfcVcfService;
use Packages\Settings\Helpers\SettingsHelper;

class NfcPublicController extends Controller
{
    public function stylesheet()
    {
        $path = NfcAssets::cssPath();
        abort_unless(is_file($path), 404);

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function show(string $slug, Request $request)
    {
        abort_unless(NfcSettings::enabled(), 404);

        $history = NfcCardSlugHistory::query()->where('old_slug', $slug)->first();
        if ($history) {
            return redirect()->route('nfc.card', array_filter([
                'slug' => $history->card?->slug ?? $history->new_slug,
                'src' => $request->query('src'),
            ]), 301);
        }

        $card = NfcCard::query()->with(['design', 'actions'])->where('slug', $slug)->firstOrFail();

        if (! $card->isPubliclyVisible()) {
            return response()->view('nfc::public.unavailable', ['card' => $card], 404);
        }

        $source = in_array($request->query('src'), ['nfc', 'qr'], true) ? $request->query('src') : 'direct';
        NfcCardVisit::query()->create([
            'nfc_card_id' => $card->id,
            'source' => $source,
            'ip_hash' => hash('sha256', (string) $request->ip()),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'visited_at' => now(),
        ]);
        $card->increment('visits_count');
        $card->update(['last_visited_at' => now()]);

        return view('nfc::public.card', [
            'card' => $card->fresh(['design', 'actions']),
            'logoUrl' => $card->logo_path
                ? asset('storage/'.$card->logo_path)
                : SettingsHelper::getLogoUrl('main', 'img/logo/logo11.png'),
            'preview' => false,
        ]);
    }

    public function vcf(string $slug, NfcVcfService $vcf)
    {
        $card = $this->publicCard($slug);
        $this->event($card, 'save_contact');

        return response($vcf->build($card), 200, [
            'Content-Type' => 'text/vcard; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$card->slug.'.vcf"',
        ]);
    }

    public function qr(string $slug, NfcQrService $qr)
    {
        $card = $this->publicCard($slug);

        return response($qr->svg($card->publicUrl('qr'), 1024), 200, [
            'Content-Type' => 'image/svg+xml',
        ]);
    }

    public function qrDownload(string $slug, NfcQrService $qr)
    {
        $card = $this->publicCard($slug);

        return response($qr->svg($card->publicUrl('qr'), 1024), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$card->slug.'-qr.svg"',
        ]);
    }

    public function event(NfcCard|string $card, Request|string $request)
    {
        if (is_string($card)) {
            $model = $this->publicCard($card);
            $type = (string) $request->input('type');
            $this->recordEvent($model, $type);

            return response()->json(['ok' => true]);
        }

        $this->recordEvent($card, (string) $request);

        return null;
    }

    private function publicCard(string $slug): NfcCard
    {
        abort_unless(NfcSettings::enabled(), 404);
        $card = NfcCard::query()->where('slug', $slug)->firstOrFail();
        abort_unless($card->isPubliclyVisible(), 404);

        return $card;
    }

    private function recordEvent(NfcCard $card, string $type): void
    {
        $allowed = ['call', 'whatsapp', 'directions', 'save_contact', 'share', 'payment_start', 'sms', 'email', 'website', 'instagram', 'telegram', 'bale', 'eitaa', 'qr'];
        if (! in_array($type, $allowed, true)) {
            return;
        }

        NfcCardEvent::query()->create([
            'nfc_card_id' => $card->id,
            'event_type' => $type,
            'created_at' => now(),
        ]);
    }
}
