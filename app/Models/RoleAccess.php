<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoleAccess extends Model
{
    use HasFactory;

    protected $fillable = ['role_id', 'subsection_id'];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function subsection()
    {
        return $this->belongsTo(AdminSubsection::class);
    }
}
