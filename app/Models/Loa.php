<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loa extends Model
{
     use HasFactory;

    protected $fillable = [
        'user_id',
        'nama',
        'nim',
        'universitas',
        'aktivitas',
        'nomor_surat',
        'generated_file_path',
        'status_id',
        'admin_id',
        'admin_notes',
        'signed_at',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
