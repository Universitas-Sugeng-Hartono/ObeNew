<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Statistik extends Model
{
    use HasFactory;
    protected $table = 'statistik_cpl_cpmk';
    protected $fillable = [
        'id',
        'id_cpmk',
        'id_cpl',
        'rata_rata_cpmk',
        'rata_rata_cpl',
        'program_id',
        'tahun_akademik',
        'semester',
    ];

    public function cpmks()
    {
        return $this->belongsTo(CPMK::class, 'id_cpmk');
    }

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'id_cpmk');
    }

    public function cpls()
    {
        return $this->belongsTo(CPL::class, 'id_cpl');
    }
}