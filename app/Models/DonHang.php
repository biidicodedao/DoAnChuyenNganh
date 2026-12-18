<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonHang extends Model
{
    protected $table = 'don_hang';

    public $timestamps = false;

    protected $fillable = [
        'ma_don',
        'nguoi_dung_id',
        'ho_ten',
        'sdt',
        'dia_chi',
        'tinh_thanh',
        'ghi_chu',
        'phuong_thuc',
        'trang_thai',
        'ma_giam_gia',
        'so_tien_giam',
        'tong_tien',
    ];

    protected $casts = [
        'so_tien_giam' => 'integer',
        'tong_tien'    => 'integer',
    ];

    public function nguoiDung()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_dung_id');
    }

    public function chiTiets()
    {
        return $this->hasMany(ChiTietDon::class, 'don_hang_id');
    }
}
