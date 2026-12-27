<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SelectionPathway extends Model
{
    protected $fillable = ['code', 'name', 'quota', 'requires_test', 'rules', 'active'];

    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'requires_test' => 'boolean',
            'rules' => 'array',
            'active' => 'boolean',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }
}
