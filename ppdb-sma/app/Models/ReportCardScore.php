<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCardScore extends Model
{
    protected $fillable = ['registration_id', 'semester', 'average_score'];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
