<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DosenMatkul extends Model
{
    use HasFactory;
    protected $table = 'dosenmatkul';
    protected $fillable = [
        'id',
        'nip',
        'kode_mk',
        'akademik',
    ];

    public function dosens()
    {
        return $this->belongsTo(Dosen::class, 'nip', 'nip');
    }

    public function matkuls()
    {
        return $this->belongsTo(Matkul::class, 'kode_mk', 'kode_mk');
    }
}
