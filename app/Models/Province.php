<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Province extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'provinces';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
    ];

    /**
     * Relation with City model.
     * هر استان می‌تواند چندین شهر داشته باشد.
     */
    public function cities()
    {
        return $this->hasMany(City::class);
    }
}
