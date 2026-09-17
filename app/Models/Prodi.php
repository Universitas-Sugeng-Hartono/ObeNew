<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prodi extends Model
{
    use HasFactory;
    protected $table = 'prodi';
    protected $fillable = [
        'ID_PRODI',
        'NAMA_PRODI',
        'FAKULTAS',
    ];

    /**
     * Mendapatkan informasi nama dan singkatan fakultas Dekan yang sedang login.
     */
    public static function getDekanFacultyInfo()
    {
        $userEmail    = session('siakad_user_email', '');
        $userName     = session('siakad_user_name', '');
        $userUsername = session('siakad_user_username', '');
        $text         = strtolower($userEmail . ' ' . $userName . ' ' . $userUsername);

        if (str_contains($text, 'tfhb') || str_contains($text, 'fthb') || str_contains($text, 'thb') || str_contains($text, 'teknologi')) {
            return [
                'name'  => 'Fakultas Teknologi, Hukum dan Bisnis',
                'short' => 'FTHB',
                'keyword' => 'TEKNOLOGI'
            ];
        } elseif (str_contains($text, 'fpik') || str_contains($text, 'fith') || str_contains($text, 'kes') || str_contains($text, 'terapan') || str_contains($text, 'humaniora')) {
            return [
                'name'  => 'Fakultas Ilmu Terapan dan Humaniora',
                'short' => 'FITH',
                'keyword' => 'TERAPAN'
            ];
        }

        return [
            'name'  => 'Fakultas',
            'short' => 'DEKAN',
            'keyword' => null
        ];
    }

    /**
     * Mendapatkan daftar Program Studi di bawah naungan Fakultas Dekan yang sedang login.
     */
    public static function getFacultyProdisForDekan()
    {
        $info = self::getDekanFacultyInfo();

        if ($info['short'] === 'FTHB') {
            return self::where('ID_PRODI', '!=', 1)
                ->where('FAKULTAS', 'like', '%TEKNOLOGI%')
                ->orderBy('NAMA_PRODI')
                ->get();
        } elseif ($info['short'] === 'FITH') {
            return self::where('ID_PRODI', '!=', 1)
                ->where(function ($q) {
                    $q->where('FAKULTAS', 'like', '%TERAPAN%')
                      ->orWhere('FAKULTAS', 'like', '%HUMANIORA%');
                })
                ->orderBy('NAMA_PRODI')
                ->get();
        }

        return self::where('ID_PRODI', '!=', 1)->orderBy('NAMA_PRODI')->get();
    }

    /**
     * Mendapatkan array ID_PRODI di bawah naungan Fakultas Dekan yang sedang login.
     */
    public static function getFacultyProdiIdsForDekan()
    {
        return self::getFacultyProdisForDekan()->pluck('ID_PRODI')->toArray();
    }

    /**
     * Mendapatkan daftar prodi yang berhak diakses sesuai role login (Admin, Dekan, Kaprodi, Dosen).
     */
    public static function getAccessibleProdis($userRole = null, $prodiId = null)
    {
        $role    = (int)($userRole ?? session('siakad_user_role'));
        $pId     = $prodiId ?? session('siakad_user_prodi_id');

        if (in_array($role, [4, 7]) && $pId) {
            return self::where('ID_PRODI', $pId)->get();
        } elseif ($role === 17) {
            return self::getFacultyProdisForDekan();
        }

        return self::where('ID_PRODI', '!=', 1)->orderBy('NAMA_PRODI')->get();
    }
}
