<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registration extends Model
{
    protected $fillable = [
        'user_id',
        'registration_number',
        'academic_year',
        'pathway',
        'selection_pathway_id',
        'source_conversion_hash',
        'form_data',
        'status',
        'verification_status',
        'test_score',
        'report_card_average',
        'final_score',
        'rank',
        'selection_result',
        'announced_at',
        'readmission_status',
    ];

    protected function casts(): array
    {
        return [
            'form_data' => 'encrypted:array',
            'announced_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function studentParent(): HasOne
    {
        return $this->hasOne(StudentParent::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RegistrationDocument::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(ReportCardScore::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function test(): HasOne
    {
        return $this->hasOne(RegistrationTest::class);
    }

    public function announcement(): HasOne
    {
        return $this->hasOne(RegistrationAnnouncement::class);
    }

    public function selectionPathway(): BelongsTo
    {
        return $this->belongsTo(SelectionPathway::class);
    }
}
