<?php

namespace App\Http\Controllers;

use App\Models\DanhMuc;
use App\Models\SanPham;
use Illuminate\Http\Request;

class SanPhamController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $dm = filter_var($request->query('dm', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $gtRaw = (string) $request->query('gt', '');
        $gt = in_array($gtRaw, ['Women', 'Men', 'Unisex'], true) ? $gtRaw : '';
        $giaToiDa = filter_var($request->query('gia', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $sx = (string) $request->query('sx', 'moi');

        $query = SanPham::with('danhMuc');
        if ($q !== '') {
            $escaped = addcslashes($q, '%_\\');
            $query->where('ten', 'like', "%{$escaped}%");
        }
        if ($dm !== false) {
            $query->where('danh_muc_id', $dm);
        }
        if ($gt !== '') {
            $query->where('gioi_tinh', $gt);
        }
        if ($giaToiDa !== false) {
            $query->where('gia', '<=', $giaToiDa);
        }

        match ($sx) {
            'gia-tang' => $query->orderBy('gia')->orderBy('id'),
            'gia-giam' => $query->orderByDesc('gia')->orderBy('id'),
            'ten'      => $query->orderBy('ten')->orderBy('id'),
            default    => $query->orderByDesc('id'),
        };

        $ds = $query->paginate(8, ['*'], 'trang')->withQueryString();
        $dsDanhMuc = DanhMuc::orderBy('ten')->get();

        $kieuSx = [
            'moi'      => 'Mới nhất',
            'gia-tang' => 'Giá tăng dần',
            'gia-giam' => 'Giá giảm dần',
            'ten'      => 'Tên A–Z',
        ];

        $loc = [
            'q'        => $q,
            'dm'       => $dm,
            'gt'       => $gt,
            'giaToiDa' => $giaToiDa,
        ];

        return view('san-pham.index', compact('ds', 'dsDanhMuc', 'kieuSx', 'loc', 'sx'));
    }

    public function show(Request $request, ?int $id = null)
    {
        $spId = $id ?? filter_var($request->query('id', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$spId) {
            abort(404);
        }

        $sp = SanPham::with('danhMuc')->find($spId);
        if ($sp === null) {
            abort(404);
        }

        $cu = [];
        foreach (explode(',', (string) $request->cookie('da_xem', '')) as $x) {
            $v = filter_var($x, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($v !== false) {
                $cu[] = (int) $v;
            }
        }
        $moi = array_slice(array_values(array_unique([$sp->id, ...$cu])), 0, 4);

        $lienQuan = SanPham::with('danhMuc')
            ->where('danh_muc_id', $sp->danh_muc_id)
            ->where('id', '<>', $sp->id)
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        return response()
            ->view('san-pham.show', compact('sp', 'lienQuan'))
            ->cookie('da_xem', implode(',', $moi), 30 * 24 * 60, '/', null, $request->isSecure(), true, false, 'Lax');
    }
}
