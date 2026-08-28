<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hasil extends Model
{
    use HasFactory;
    protected $table = 'hasil_cpl_mahasiswa';
    protected $fillable = [
        'id',
        'nim',
        'id_cpl',
        'nilai_cpl',
        'tahun_akademik',
        'program_id',
    ];

    public function cpls()
    {
        return $this->belongsTo(CPL::class, 'id_cpl');
    }
    public function mahasiswas()
    {
        return $this->belongsTo(Mahasiswa::class, 'nim');
    }

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class, 'nim', 'nim');
    }
}