<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CPMKCPL extends Model
{
    use HasFactory;
    protected $table = 'cpmk_cpl';
    protected $fillable = [
        'id',
        'id_cpmk',
        'id_cpl',
        'bobot',
        'program_id',
        'id_kurikulum',
        'tahun_akademik',
        'semester',
    ];

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'id_cpmk', 'id');
    }

    public function cpls()
    {
        return $this->belongsTo(CPL::class, 'id_cpl');
    }

    public function cpmks()
    {
        return $this->belongsTo(CPMK::class, 'id_cpmk');
    }
}