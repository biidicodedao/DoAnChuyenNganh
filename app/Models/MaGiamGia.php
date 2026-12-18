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
        'da_su_dung',
        'don_hang_id',
        'ngay_het_han',
        'ngay_su_dung',
    ];

    protected $casts = [
        'gia_tri'       => 'integer',
        'giam_toi_da'   => 'integer',
        'don_toi_thieu' => 'integer',
        'da_su_dung'    => 'boolean',
    ];

    public function donHang()
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }
}
