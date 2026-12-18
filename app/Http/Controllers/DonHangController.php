<?php

namespace App\Http\Controllers;

use App\Models\DonHang;
use Illuminate\Http\Request;

class DonHangController extends Controller
{
    public function index(Request $request, ?int $id = null)
    {
        $user = $request->user();
        $xemId = $id ?? filter_var($request->query('id', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        $chiTietDon = null;
        if ($xemId) {
            $chiTietDon = DonHang::with(['chiTiets.sanPham'])
                ->where('id', $xemId)
                ->where('nguoi_dung_id', $user->id)
                ->first();

            if ($chiTietDon === null) {
                abort(404);
            }
        }

        $dsDon = DonHang::withSum('chiTiets as tong_mon', 'so_luong')
            ->where('nguoi_dung_id', $user->id)
            ->orderByDesc('ngay_dat')
            ->orderByDesc('id')
            ->get();

        return view('don-hang.index', compact('chiTietDon', 'dsDon'));
    }
}
