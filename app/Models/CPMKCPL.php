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

    /**
     * CPL yang terkait dengan baris ini
     */
    public function cpls()
    {
        return $this->belongsTo(CPL::class, 'id_cpl');
    }

    /**
     * CPMK yang terkait dengan baris ini
     */
    public function cpmks()
    {
        return $this->belongsTo(CPMK::class, 'id_cpmk');
    }
}