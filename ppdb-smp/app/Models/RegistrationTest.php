<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationTest extends Model
{
    protected $fillable = ['registration_id', 'entered_by', 'test_at', 'score', 'notes'];

    protected function casts(): array
    {
        return ['test_at' => 'immutable_datetime'];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
