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
        'id_cpmk',
        'deskripsi',
        'program_id',
    ];

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'id_cpmk');
    }
}