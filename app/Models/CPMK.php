<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CPMK extends Model
{
    use HasFactory;
    protected $table = 'cpmk';
    protected $fillable = [
        'id',
        'kode_cpmk',
        'id_kurikulum',
        'id_cpmk',
        'deskripsi',
        'program_id',
        'tahun_akademik',
        'semester',
    ];

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'id_cpmk');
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
}