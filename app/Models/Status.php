<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'label',
        'color',
        'description',
    ];

    // Helper method untuk get status by code
    public static function getByCode($code)
    {
        return self::where('code', $code)->first();
    }

    // Relasi ke dokumen
    public function loas()
    {
        return $this->hasMany(Loa::class);
    }

    public function ias()
    {
        return $this->hasMany(Ia::class);
    }

    public function moas()
    {
        return $this->hasMany(Moa::class);
    }
}
