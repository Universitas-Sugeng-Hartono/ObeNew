<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CPL extends Model
{
    use HasFactory;
    protected $table = 'cpl';
    protected $fillable = [
        'id',
        'kode_cpl',
        'id_pl',
        'id_kurikulum',
        'deskripsi_cpl',
        'program_id',
        'tahun_akademik',
        'semester',
    ];

    public function pls()
    {
        return $this->belongsTo(PL::class, 'id_pl');
    }

    public function cplPls()
    {
        return $this->hasMany(CPLPL::class, 'id_cpl');
    }

    public function profilLulusans()
    {
        return $this->belongsToMany(PL::class, 'cpl_pl', 'id_cpl', 'id_pl')->withPivot('bobot');
    }

    public function kurikulums()
    {
        return $this->belongsTo(Kurikulum::class, 'id_kurikulum', 'id');
    }

    public function getNamaKurikulumAttribute()
    {
        if ($this->kurikulums) {
            return $this->kurikulums->NAMA_KURIKULUM;
        }
        if ($this->id_kurikulum) {
            $kur = Kurikulum::where('ID_KURIKULUM', $this->id_kurikulum)->orWhere('id', $this->id_kurikulum)->first();
            return $kur ? $kur->NAMA_KURIKULUM : $this->id_kurikulum;
        }
        return '-';
    }

    public function programs()
    {
        return $this->belongsTo(Prodi::class, 'program_id', 'ID_PRODI');
    }
}