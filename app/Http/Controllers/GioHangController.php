<?php

namespace App\Http\Controllers;

use App\Models\SanPham;
use App\Services\GioHangService;
use Illuminate\Http\Request;

class GioHangController extends Controller
{
    public function __construct(private GioHangService $gio)
    {
    }

    public function index()
    {
        [$mucGio, $dsSp] = $this->gio->donSachKhongTonTai();
        $tong = $this->gio->tongTien();

        return view('gio-hang.index', compact('mucGio', 'dsSp', 'tong'));
    }

    public function store(Request $request)
    {
        $hanhDong = (string) $request->input('hanh_dong', '');

        if ($hanhDong === 'them') {
            $id = filter_var($request->input('id', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $sl = filter_var($request->input('sl', '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
            $sz = (string) $request->input('kich_co', '');
            $ms = (string) $request->input('mau_sac', '');

            $sp = $id ? SanPham::find($id) : null;
            if ($sp === null || $sl === false) {
                return redirect()->route('gio-hang.index')->with('flash', 'Sản phẩm hoặc số lượng không hợp lệ.');
            }

            $szList = $sp->danhSachKichCo();
            $szHopLe = in_array($sz, $szList, true) ? $sz : ($szList[0] ?? '');
            $msHopLe = in_array($ms, $sp->danhSachMauSac(), true) ? $ms : ($sp->danhSachMauSac()[0] ?? '#171717');
            $daCoTrongGio = $this->gio->soLuongSanPham($sp->id);

            if ($daCoTrongGio + $sl > $sp->ton_kho) {
                $conLai = max(0, $sp->ton_kho - $daCoTrongGio);
                return redirect()->route('gio-hang.index')->with(
                    'flash',
                    "Sản phẩm \"{$sp->ten}\" chỉ còn {$sp->ton_kho} món trong kho (bạn đã có {$daCoTrongGio} trong giỏ, có thể thêm tối đa {$conLai})."
                );
            }

            $this->gio->them($sp->id, $sl, $szHopLe, $msHopLe);
            if ($request->has('mua_ngay')) {
                return redirect()->route('dat-hang.create');
            }
            return redirect()->route('gio-hang.index')->with('flash', "Đã thêm \"{$sp->ten}\" vào giỏ hàng.");
        }

        if ($hanhDong === 'cap_nhat') {
            $khoa = (string) $request->input('khoa', '');
            $sl = filter_var($request->input('sl', '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99]]);
            $mucCu = $this->gio->tatCa()[$khoa] ?? null;

            if ($khoa !== '' && $sl !== false && $mucCu !== null) {
                if ($sl === 0) {
                    $this->gio->capNhat($khoa, 0);
                    return redirect()->route('gio-hang.index')->with('flash', 'Đã xóa sản phẩm khỏi giỏ hàng.');
                }

                $sp = SanPham::find((int) $mucCu['san_pham_id']);
                if ($sp === null) {
                    $this->gio->xoa($khoa);
                    return redirect()->route('gio-hang.index')->with('flash', 'Sản phẩm không còn tồn tại và đã được xóa khỏi giỏ.');
                }

                $khacTrongGio = $this->gio->soLuongSanPham($sp->id, $khoa);
                if ($khacTrongGio + $sl > $sp->ton_kho) {
                    return redirect()->route('gio-hang.index')->with('flash', "Sản phẩm \"{$sp->ten}\" chỉ còn {$sp->ton_kho} món trong kho.");
                }

                $this->gio->capNhat($khoa, $sl);
                return redirect()->route('gio-hang.index')->with('flash', 'Đã cập nhật số lượng giỏ hàng.');
            }
        } elseif ($hanhDong === 'xoa') {
            $khoa = (string) $request->input('khoa', '');
            if ($khoa !== '') {
                $this->gio->xoa($khoa);
                return redirect()->route('gio-hang.index')->with('flash', 'Đã xóa sản phẩm khỏi giỏ hàng.');
            }
        } elseif ($hanhDong === 'xoa_het') {
            $this->gio->xoaHet();
            return redirect()->route('gio-hang.index')->with('flash', 'Đã làm trống giỏ hàng.');
        }

        return redirect()->route('gio-hang.index');
    }
}
