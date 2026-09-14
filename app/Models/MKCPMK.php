<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MKCPMK extends Model
{
    use HasFactory;
    protected $table = 'mk_cpmk';
    protected $fillable = [
        'id',
        'id_cpmk',
        'id_mk',
        'bobot',
        'program_id',
        'id_kurikulum',
        'tahun_akademik',
        'semester',
    ];

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'id_mk');
    }

    public function cpmks()
    {
        return $this->belongsTo(CPMK::class, 'id_cpmk');
    }
}