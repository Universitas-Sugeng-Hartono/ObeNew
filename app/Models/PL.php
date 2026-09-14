<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PL extends Model
{
    use HasFactory;
    protected $table = 'pl';
    protected $fillable = [
        'id',
        'kode_pl',
        'id_kurikulum',
        'deskripsi_pl',
        'capaian_pl',
        'jenis_pl',
        'program_id',
        'tahun_akademik',
        'semester',
    ];

    public function kurikulums()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum');
    }

    public function programs()
    {
        return $this->belongsTo(Prodi::class, 'program_id', 'ID_PRODI');
    }

    public function cpl_pls()
    {
        return $this->hasMany(CPLPL::class, 'id_pl');
    }
}