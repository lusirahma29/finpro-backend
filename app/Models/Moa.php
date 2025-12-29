<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Moa extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'original_filename',
        'file_path',
        'signed_file_path',
        'keterangan',
        'status_id',
        'admin_id',
        'admin_notes',
        'signed_at',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    // Relasi ke User yang upload
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke Admin yang handle
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    // Relasi ke Status
    public function status()
    {
        return $this->belongsTo(Status::class);
    }
}
