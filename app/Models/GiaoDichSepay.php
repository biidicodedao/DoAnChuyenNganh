<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GiaoDichSepay extends Model
{
    protected $table = 'giao_dich_sepay';

    public $timestamps = false;

    protected $fillable = [
        'sepay_id',
        'don_hang_id',
        'ma_don',
        'cong_thanh_toan',
        'so_tien',
        'noi_dung',
        'ma_tham_chieu',
        'ngay_giao_dich',
    ];

    public function donHang()
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }
}
