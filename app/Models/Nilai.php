<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    use HasFactory;
    protected $table = 'nilai';
    protected $fillable = [
        'id',
        'nim',
        'kode_mk',
        'nilai',
        'nilai_huruf',
        'tahun_ajaran',
        'id_dosen_mata_kuliah',
    ];

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'kode_mk', 'kode_mk');
    }
    public function mahasiswas()
    {
        return $this->belongsTo(Mahasiswa::class, 'nim', 'nim');
    }
    public function dosenmatkuls()
    {
        return $this->belongsTo(DosenMatkul::class, 'id_dosen_mata_kuliah');
    }
}
