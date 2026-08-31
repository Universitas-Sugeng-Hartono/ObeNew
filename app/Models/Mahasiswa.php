<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    use HasFactory;
    protected $table = 'mahasiswa';
    protected $fillable = [
        'id',
        'nim',
        'nama',
        'angkatan',
        'prodi',
    ];

    public function prodis()
    {
        return $this->belongsTo(Prodi::class, 'prodi', 'ID_PRODI');
    }
}
