<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ia extends Model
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



    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }


    public function status()
    {
        return $this->belongsTo(Status::class);
    }
}
