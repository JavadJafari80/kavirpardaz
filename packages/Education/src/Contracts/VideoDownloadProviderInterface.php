<?php

namespace Packages\Education\Contracts;

use Packages\Education\Models\Video;
use Symfony\Component\HttpFoundation\Response;

interface VideoDownloadProviderInterface
{
    public function download(Video $video): Response;
}
