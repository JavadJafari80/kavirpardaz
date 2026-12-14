<?php

namespace Packages\Education\Contracts;

use Illuminate\Http\UploadedFile;
use Packages\Education\Models\Video;
use Packages\Education\Models\VideoFile;

interface VideoStorageProviderInterface
{
    public function store(Video $video, UploadedFile $file): VideoFile;

    public function delete(VideoFile $file): void;
}
