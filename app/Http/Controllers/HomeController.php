<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $moiVe = SanPham::with('danhMuc')
            ->orderByDesc('noi_bat')
            ->orderBy('id')
            ->limit(8)
            ->get();

        $daXemIds = [];
        $cookieVal = (string) $request->cookie('da_xem', '');
        foreach (explode(',', $cookieVal) as $x) {
            $id = filter_var($x, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id !== false) {
                $daXemIds[] = (int) $id;
            }
        }
        $daXemIds = array_values(array_unique($daXemIds));

        $daXem = collect();
        if (!empty($daXemIds)) {
            $map = SanPham::whereIn('id', $daXemIds)->get()->keyBy('id');
            foreach ($daXemIds as $id) {
                if ($map->has($id)) {
                    $daXem->push($map->get($id));
                }
            }
        }

        return view('home.index', compact('moiVe', 'daXem'));
    }

    public function gioiThieu()
    {
        return view('home.gioi-thieu');
    }
}
