<?php

namespace App\Http\Controllers;

use App\Services\DonHangService;
use App\Services\GioHangService;
use App\Support\AuraHelper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class DatHangController extends Controller
{
    public function __construct(
        private GioHangService $gio,
        private DonHangService $donHangService,
    ) {
    }

    public function create()
    {
        [$mucGio, $dsSp] = $this->gio->donSachKhongTonTai();
        if (empty($mucGio)) {
            return redirect()->route('san-pham.index')
                ->with('flash', 'Giỏ hàng đang trống, hãy chọn sản phẩm trước khi đặt hàng.');
        }

        $dsTinh = AuraHelper::tinhThanhVietNam();
        $tong = $this->gio->tongTien();

        return view('dat-hang.create', compact('mucGio', 'dsSp', 'dsTinh', 'tong'));
    }

    public function store(Request $request)
    {
        [$mucGio] = $this->gio->donSachKhongTonTai();
        if (empty($mucGio)) {
            return redirect()->route('san-pham.index')
                ->with('flash', 'Giỏ hàng đang trống, hãy chọn sản phẩm trước khi đặt hàng.');
        }

        $dsTinh = AuraHelper::tinhThanhVietNam();

        $validated = $request->validate([
            'ho_ten'      => ['required', 'string', 'min:2', 'max:100'],
            'sdt'         => ['required', 'string', function ($attr, $val, $fail) {
                if (!preg_match('/^0[0-9]{8,10}$/', preg_replace('/\s+/', '', (string) $val))) {
                    $fail('Số điện thoại không hợp lệ (ví dụ: 0905123456)');
                }
            }],
            'tinh_thanh'  => ['required', 'string', Rule::in($dsTinh)],
            'quan_huyen'  => ['nullable', 'string', 'max:100'],
            'phuong_xa'   => ['nullable', 'string', 'max:100'],
            'dia_chi'     => ['required', 'string', 'min:3', 'max:255'],
            'ghi_chu'     => ['nullable', 'string', 'max:500'],
            'phuong_thuc' => ['nullable', 'string', Rule::in(['COD', 'BANK_TRANSFER'])],
            'ma_giam_gia' => ['nullable', 'string', 'max:32'],
        ], [
            'ho_ten.required'     => 'Họ tên phải dài 2 – 100 ký tự',
            'ho_ten.min'          => 'Họ tên phải dài 2 – 100 ký tự',
            'ho_ten.max'          => 'Họ tên phải dài 2 – 100 ký tự',
            'sdt.required'        => 'Số điện thoại không hợp lệ (ví dụ: 0905123456)',
            'tinh_thanh.required' => 'Vui lòng chọn Tỉnh / Thành phố',
            'tinh_thanh.in'       => 'Vui lòng chọn Tỉnh / Thành phố',
            'dia_chi.required'    => 'Vui lòng nhập số nhà, tên đường nhận hàng',
            'dia_chi.min'         => 'Vui lòng nhập số nhà, tên đường nhận hàng',
        ]);

        $diaChiDayDu = implode(', ', array_filter([
            trim($validated['dia_chi']),
            trim((string) ($validated['phuong_xa'] ?? '')),
            trim((string) ($validated['quan_huyen'] ?? '')),
        ], fn($v) => $v !== ''));

        $duLuu = [
            'ho_ten'      => trim($validated['ho_ten']),
            'sdt'         => trim($validated['sdt']),
            'dia_chi'     => mb_substr($diaChiDayDu, 0, 255),
            'tinh_thanh'  => $validated['tinh_thanh'],
            'ghi_chu'     => trim((string) ($validated['ghi_chu'] ?? '')),
            'phuong_thuc' => $validated['phuong_thuc'] ?? 'COD',
            'ma_giam_gia' => trim((string) ($validated['ma_giam_gia'] ?? '')),
        ];

        try {
            $donHang = $this->donHangService->taoDonHang((int) $request->user()->id, $duLuu, $mucGio);
            $this->gio->xoaHet();

            return redirect()
                ->route('don-hang.index', ['id' => $donHang->id])
                ->with('flash', "Đặt hàng thành công! Mã đơn hàng của bạn là #{$donHang->ma_don}.");
        } catch (RuntimeException $e) {
            return back()->withInput()->with('loiChung', $e->getMessage());
        }
    }
}
