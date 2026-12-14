<?php

namespace Packages\Education\DTOs;

final class PlaybackTicket
{
    public function __construct(
        public readonly string $mode,
        public readonly ?string $url = null,
        public readonly ?string $disk = null,
        public readonly ?string $path = null,
        public readonly ?string $mime = null,
    ) {}
}
