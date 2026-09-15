<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubCPMK extends Model
{
    use HasFactory;
    protected $table = 'sub_cpmk';
    protected $fillable = [
        'id',
        'kode_sub_cpmk',
        'deskripsi',
        'bobot',
        'id_cpmk',
        'id_matkul',
        'id_kurikulum',
        'tahun_akademik',
        'semester',
        'program_id',
    ];

    public function cpmks()
    {
        return $this->belongsTo(CPMK::class, 'id_cpmk');
    }

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'id_matkul');
    }

    public function kurikulums()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id');
    }

    public function prodis()
    {
        return $this->belongsTo(Prodi::class, 'program_id', 'ID_PRODI');
    }
}
