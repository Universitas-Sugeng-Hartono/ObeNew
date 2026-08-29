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
        'deskripsi_cpl',
        'program_id',
    ];

    public function pls()
    {
        return $this->belongsTo(PL::class, 'id_pl');
    }

    public function programs()
    {
        return $this->belongsTo(Prodi::class, 'program_id', 'ID_PRODI');
    }
}