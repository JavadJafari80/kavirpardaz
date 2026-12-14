<?php

namespace Packages\Education\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Packages\Education\Models\Entitlement;

class EducationAccessGranted
{
    use Dispatchable;

    public function __construct(public Entitlement $entitlement) {}
}
