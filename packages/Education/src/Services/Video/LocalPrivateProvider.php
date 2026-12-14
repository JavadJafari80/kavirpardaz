<?php

namespace Packages\Education\Services\Video;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Packages\Education\Contracts\VideoDownloadProviderInterface;
use Packages\Education\Contracts\VideoPlaybackProviderInterface;
use Packages\Education\Contracts\VideoStorageProviderInterface;
use Packages\Education\DTOs\PlaybackTicket;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoFile;
use Symfony\Component\HttpFoundation\Response;

class LocalPrivateProvider implements VideoDownloadProviderInterface, VideoPlaybackProviderInterface, VideoStorageProviderInterface
{
    public function store(Video $video, UploadedFile $file): VideoFile
    {
        $mime = $this->detectedMime($file);
        $extension = $this->extensionFor($mime);
        $disk = (string) config('education.storage.disk', 'local');
        $directory = trim((string) config('education.storage.directory', 'education/private'), '/');
        $path = $file->storeAs($directory, (string) Str::uuid().'.'.$extension, $disk);

        $video->files()->where('is_current', true)->get()->each(function (VideoFile $current) {
            Storage::disk($current->disk)->delete($current->path);
            $current->delete();
        });

        return $video->files()->create([
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
            'mime' => $mime,
            'size_bytes' => $file->getSize() ?: 0,
            'status' => 'ready',
            'is_current' => true,
        ]);
    }

    public function delete(VideoFile $file): void
    {
        Storage::disk($file->disk)->delete($file->path);
        $file->delete();
    }

    public function ticket(Video $video): PlaybackTicket
    {
        $file = $video->currentFile();
        if (! $file || ! Storage::disk($file->disk)->exists($file->path)) {
            throw ValidationException::withMessages(['video' => 'فایل ویدئو روی سرور پیدا نشد.']);
        }

        return new PlaybackTicket('file', null, $file->disk, $file->path, $file->mime);
    }

    public function download(Video $video): Response
    {
        $ticket = $this->ticket($video);
        $name = Str::slug($video->title) ?: 'video';
        $extension = pathinfo((string) $ticket->path, PATHINFO_EXTENSION);

        return Storage::disk((string) $ticket->disk)->download(
            (string) $ticket->path,
            $name.($extension ? '.'.$extension : ''),
            [
                'Content-Type' => (string) $ticket->mime,
                'Cache-Control' => 'private, no-store',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]
        );
    }

    public function stream(Video $video): Response
    {
        $ticket = $this->ticket($video);

        return Storage::disk((string) $ticket->disk)->response(
            (string) $ticket->path,
            null,
            [
                'Content-Type' => (string) $ticket->mime,
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'private, no-store',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]
        );
    }

    private function detectedMime(UploadedFile $file): string
    {
        $allowed = config('education.upload.video_mimes', []);
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file($file->getRealPath()) ?: '';
        if (! in_array($detected, $allowed, true)) {
            throw ValidationException::withMessages([
                'file' => 'فرمت ویدئو مجاز نیست. فقط MP4، WebM و MOV پذیرفته می‌شود.',
            ]);
        }
        $max = education_upload_max_kilobytes() * 1024;
        if (($file->getSize() ?: 0) > $max) {
            throw ValidationException::withMessages(['file' => education_upload_too_large_message()]);
        }

        return $detected;
    }

    private function extensionFor(string $mime): string
    {
        return match ($mime) {
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            default => 'mp4',
        };
    }
}
