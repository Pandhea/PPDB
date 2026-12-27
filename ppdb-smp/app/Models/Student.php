<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = ['full_name', 'nik', 'nisn'];

    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'nisn' => 'encrypted',
        ];
    }
}
