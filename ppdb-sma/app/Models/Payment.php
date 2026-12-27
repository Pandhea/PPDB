<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'registration_id',
        'verified_by',
        'amount',
        'method',
        'proof_path',
        'status',
        'verification_note',
        'verified_at',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'immutable_datetime'];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
