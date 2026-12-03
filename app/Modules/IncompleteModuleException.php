<?php

namespace App\Modules;

use RuntimeException;

class IncompleteModuleException extends RuntimeException
{
    public function __construct(
        public readonly string $module,
        public readonly string $provider,
    ) {
        parent::__construct(
            "Module [{$module}] is enabled but [{$provider}] was not found."
        );
    }
}
