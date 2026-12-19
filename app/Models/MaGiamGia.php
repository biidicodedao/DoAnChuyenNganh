<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaGiamGia extends Model
{
    protected $table = 'ma_giam_gia';

    public $timestamps = false;

    protected $fillable = [
        'ma',
        'loai',
        'gia_tri',
        'giam_toi_da',
        'don_toi_thieu',
        'gioi_han_luot',
        'so_luot_da_dung',
        'da_su_dung',
        'don_hang_id',
        'ngay_het_han',
        'ngay_su_dung',
    ];

    protected $casts = [
        'gia_tri'         => 'integer',
        'giam_toi_da'     => 'integer',
        'don_toi_thieu'   => 'integer',
        'gioi_han_luot'   => 'integer',
        'so_luot_da_dung' => 'integer',
        'da_su_dung'      => 'boolean',
    ];

    public function donHang()
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }

    public function suDungs()
    {
        return $this->hasMany(SuDungMaGiam::class, 'ma_giam_gia_id');
    }
}
