<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChiTietDon extends Model
{
    protected $table = 'chi_tiet_don';

    public $timestamps = false;

    protected $fillable = [
        'don_hang_id',
        'san_pham_id',
        'kich_co',
        'mau_sac',
        'so_luong',
        'don_gia',
    ];

    protected $casts = [
        'so_luong' => 'integer',
        'don_gia'  => 'integer',
    ];

    public function donHang()
    {
        return $this->belongsTo(DonHang::class, 'don_hang_id');
    }

    public function sanPham()
    {
        return $this->belongsTo(SanPham::class, 'san_pham_id');
    }
}
