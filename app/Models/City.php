<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cities';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'province_id',
    ];

    /**
     * Relation with Province model.
     * هر شهر متعلق به یک استان است.
     */
    public function province()
    {
        return $this->belongsTo(Province::class);
    }
}
