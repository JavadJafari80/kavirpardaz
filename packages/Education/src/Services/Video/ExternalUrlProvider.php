<?php

namespace Packages\Education\Services\Video;

use Illuminate\Validation\ValidationException;
use Packages\Education\Contracts\VideoDownloadProviderInterface;
use Packages\Education\Contracts\VideoPlaybackProviderInterface;
use Packages\Education\DTOs\PlaybackTicket;
use Packages\Education\Exceptions\EducationAccessDeniedException;
use Packages\Education\Models\Video;
use Symfony\Component\HttpFoundation\Response;

class ExternalUrlProvider implements VideoDownloadProviderInterface, VideoPlaybackProviderInterface
{
    public function ticket(Video $video): PlaybackTicket
    {
        $prepared = $this->prepare($this->httpsUrl($video));
        $mode = $prepared['playback_type'] === 'embed' ? 'embed' : 'redirect';

        return new PlaybackTicket($mode, $prepared['url']);
    }

    /**
     * @return array{url: string, playback_type: string, provider: ?string}
     */
    public function prepare(string $url): array
    {
        $this->assertUrl($url);
        $parts = parse_url($url);
        $host = strtolower((string) preg_replace('/^www\./', '', (string) ($parts['host'] ?? '')));
        $path = (string) ($parts['path'] ?? '');
        $embed = $this->embedUrl($host, $path, $url);
        if ($embed !== null) {
            return ['url' => $embed['url'], 'playback_type' => 'embed', 'provider' => $embed['provider']];
        }
        if (preg_match('/\.(mp4|webm|mov|m4v|ogv)$/i', $path)) {
            return ['url' => $url, 'playback_type' => 'file', 'provider' => null];
        }

        return ['url' => $url, 'playback_type' => 'embed', 'provider' => null];
    }

    public function download(Video $video): Response
    {
        if (! $video->allow_download || $video->playback_type === 'embed') {
            throw new EducationAccessDeniedException('دانلود این ویدئو فعال نیست.');
        }

        return redirect()->away($this->httpsUrl($video));
    }

    public function assertUrl(?string $url): void
    {
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw ValidationException::withMessages(['external_url' => 'نشانی ویدئوی خارجی معتبر نیست.']);
        }
        if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            throw ValidationException::withMessages(['external_url' => 'فقط نشانی https پذیرفته می‌شود.']);
        }
    }

    private function httpsUrl(Video $video): string
    {
        $this->assertUrl($video->external_url);

        return (string) $video->external_url;
    }

    /**
     * @return array{url: string, provider: string}|null
     */
    private function embedUrl(string $host, string $path, string $url): ?array
    {
        if (in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'youtu.be'], true)) {
            $id = '';
            if ($host === 'youtu.be') {
                $id = trim($path, '/');
            } else {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $id = (string) ($query['v'] ?? '');
                if ($id === '' && preg_match('#/(?:embed|shorts)/([^/?]+)#', $path, $match)) {
                    $id = $match[1];
                }
            }
            if ($id !== '') {
                return ['url' => 'https://www.youtube.com/embed/'.$id, 'provider' => 'youtube'];
            }
        }
        if ($host === 'vimeo.com' && preg_match('#/(\d+)#', $path, $match)) {
            return ['url' => 'https://player.vimeo.com/video/'.$match[1], 'provider' => 'vimeo'];
        }
        if ($host === 'aparat.com' && (preg_match('#/v/([^/?]+)#', $path, $match) || preg_match('#videohash/([^/?]+)#', $path, $match))) {
            return ['url' => 'https://www.aparat.com/video/video/embed/videohash/'.$match[1].'/vt/frame', 'provider' => 'aparat'];
        }

        return null;
    }
}
