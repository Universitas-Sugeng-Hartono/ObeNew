<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kurikulum extends Model
{
    use HasFactory;
    protected $table = 'kurikulum';
    protected $fillable = [
        'ID_PRODI',
        'ID_KURIKULUM',
        'NAMA_KURIKULUM',
    ];

    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'ID_PRODI', 'ID_PRODI');
    }
}
