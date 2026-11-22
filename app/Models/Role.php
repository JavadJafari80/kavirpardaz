<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'roles';

    protected $fillable = [
        'role_name',
        'role_type',
    ];

    public function accessibleSubSections()
    {
        return $this->belongsToMany(AdminSubsection::class, 'role_accesses', 'role_id', 'subsection_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_role', 'role_id', 'user_id');
    }
}
