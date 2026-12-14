<?php

namespace Packages\Education\Policies;

use App\Models\User;

class EducationPolicy
{
    public function manage(?User $user): bool
    {
        return (bool) $user?->isAdmin();
    }
}
