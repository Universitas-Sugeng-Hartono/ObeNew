<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CPLPL extends Model
{
    use HasFactory;
    protected $table = 'cpl_pl';
    protected $fillable = [
        'id',
        'id_pl',
        'id_cpl',
        'bobot',
        'program_id',
        'id_kurikulum',
        'tahun_akademik',
        'semester',
    ];

    public function pls()
    {
        return $this->belongsTo(PL::class, 'id_pl');
    }

    public function cpls()
    {
        return $this->belongsTo(CPL::class, 'id_cpl');
    }

    public function programs()
    {
        return $this->belongsTo(Prodi::class, 'program_id', 'ID_PRODI');
    }
}