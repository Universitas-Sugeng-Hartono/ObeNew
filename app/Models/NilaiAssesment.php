<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NilaiAssesment extends Model
{
    use HasFactory;

    protected $table = 'nilai_assesment';

    protected $fillable = [
        'nim',
        'id_assesment',
        'nilai',
        'tahun_ajaran',
        'semester',
        'program_id',
        'id_kurikulum',
    ];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class, 'nim', 'nim');
    }

    public function assesment()
    {
        return $this->belongsTo(Assesment::class, 'id_assesment');
    }

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'program_id', 'ID_PRODI');
    }

    public function kurikulums()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id');
    }

    public function kurikulum()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id');
    }
}
