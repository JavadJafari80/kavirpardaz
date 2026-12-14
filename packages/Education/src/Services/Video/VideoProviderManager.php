<?php

namespace Packages\Education\Services\Video;

use Packages\Education\DTOs\PlaybackTicket;
use Packages\Education\Exceptions\InvalidVideoProviderException;
use Packages\Education\Models\Video;
use Symfony\Component\HttpFoundation\Response;

class VideoProviderManager
{
    public function __construct(
        private LocalPrivateProvider $local,
        private ExternalUrlProvider $external,
    ) {}

    public function assertProvider(string $provider): void
    {
        $allowed = config('education.video.providers', ['local', 'external']);
        if (! in_array($provider, $allowed, true)) {
            throw new InvalidVideoProviderException('سرویس میزبانی ویدئو معتبر نیست.');
        }
    }

    public function storeLocal(Video $video, \Illuminate\Http\UploadedFile $file)
    {
        $this->assertProvider('local');

        return $this->local->store($video, $file);
    }

    public function ticket(Video $video): PlaybackTicket
    {
        $this->assertProvider((string) $video->provider);

        return $video->provider === 'external'
            ? $this->external->ticket($video)
            : $this->local->ticket($video);
    }

    public function stream(Video $video): Response
    {
        $this->assertProvider((string) $video->provider);
        if ($video->provider === 'external') {
            return redirect()->away($this->external->ticket($video)->url);
        }

        return $this->local->stream($video);
    }

    /**
     * پخش فعلی progressive است. HLS فقط وقتی فعال می‌شود که سرویس قطعه‌بندی وصل شده باشد.
     */
    public function streamDriver(): string
    {
        $driver = (string) config('education.video.stream_driver', 'progressive');
        if ($driver === 'hls' && config('education.video.hls_enabled') === true) {
            return 'hls';
        }

        return 'progressive';
    }

    public function download(Video $video): Response
    {
        $this->assertProvider((string) $video->provider);

        return $video->provider === 'external'
            ? $this->external->download($video)
            : $this->local->download($video);
    }
}
