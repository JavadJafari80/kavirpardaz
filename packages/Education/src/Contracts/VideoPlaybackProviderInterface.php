<?php

namespace Packages\Education\Contracts;

use Packages\Education\DTOs\PlaybackTicket;
use Packages\Education\Models\Video;

interface VideoPlaybackProviderInterface
{
    public function ticket(Video $video): PlaybackTicket;
}
