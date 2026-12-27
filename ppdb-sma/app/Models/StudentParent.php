<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentParent extends Model
{
    protected $fillable = [
        'registration_id',
        'mother_name',
        'mother_nik',
        'mother_job',
        'mother_phone',
        'father_name',
        'father_nik',
        'father_job',
        'father_phone',
    ];

    protected function casts(): array
    {
        return [
            'mother_nik' => 'encrypted',
            'father_nik' => 'encrypted',
        ];
    }
}
