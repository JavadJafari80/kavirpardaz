<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminSubsection extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'link', 'icon', 'section_id'];

    public function section()
    {
        return $this->belongsTo(AdminSection::class, 'section_id');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_accesses', 'subsection_id', 'role_id');
    }
}
