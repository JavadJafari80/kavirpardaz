<?php

namespace Packages\Education\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Packages\Pricing\Models\PricingModule;

class SoftwareMapping extends Model
{
    protected $table = 'edu_software_mappings';

    protected $fillable = ['module_id', 'pricing_module_id'];

    protected $casts = [
        'module_id' => 'integer',
        'pricing_module_id' => 'integer',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }

    public function pricingModule(): BelongsTo
    {
        return $this->belongsTo(PricingModule::class, 'pricing_module_id');
    }
}
