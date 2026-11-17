<?php

namespace Sadad\Facades;

use Illuminate\Support\Facades\Facade;

class Sadad extends Facade
{
    public static function getFacadeAccessor(): string
    {
        return 'Sadad';
    }
}
