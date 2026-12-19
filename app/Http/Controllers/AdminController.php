<?php

namespace App\Http\Controllers;

use App\Models\AnhSanPham;
use App\Models\DanhMuc;
use App\Models\DonHang;
use App\Models\GiaoDichSepay;
use App\Models\LienHe;
use App\Models\MaGiamGia;
use App\Models\NguoiDung;
use App\Models\SanPham;
use App\Services\CloudinaryService;
use App\Services\DonHangService;
use App\Services\MaGiamGiaService;
use App\Support\AuraHelper;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class AdminController extends Controller
{
    public function __construct(
        private DonHangService $donHangService,
        private MaGiamGiaService $maGiamGiaService,
        private CloudinaryService $cloudinaryService,
    ) {
    }

    public function index(Request $request)
    {
        $tab = (string) $request->query('tab', 'tong-quan');
        $tabsHopLe = ['tong-quan', 'san-pham', 'don-hang', 'ma-giam-gia', 'khach-hang', 'sepay', 'lien-he'];
        if (!in_array($tab, $tabsHopLe, true)) {
            $tab = 'tong-quan';
        }

        $tongDoanhThu = (int) DonHang::where('trang_thai', '<>', 'Cancelled')->sum('tong_tien');
        $tongDon = DonHang::count();
        $tongSp = SanPham::count();
        $tongLh = LienHe::count();
        $tongKh = NguoiDung::count();
        $tongSepay = GiaoDichSepay::count();
        $tongTienSepay = (int) GiaoDichSepay::sum('so_tien');
        $spSapHet = SanPham::where('ton_kho', '<=', 10)->orderBy('ton_kho')->limit(6)->get();

        // Dữ liệu biểu đồ doanh thu theo ngày (tối đa 10 ngày có đơn gần nhất)
        $doanhThuTheoNgay = DonHang::selectRaw('DATE(ngay_dat) as ngay, SUM(tong_tien) as doanh_thu, COUNT(*) as so_don')
            ->where('trang_thai', '<>', 'Cancelled')
            ->groupByRaw('DATE(ngay_dat)')
            ->orderByDesc('ngay')
            ->limit(10)
            ->get()
            ->reverse()
            ->values();

        // Dữ liệu biểu đồ tròn trạng thái đơn hàng
        $demTrangThai = DonHang::selectRaw('trang_thai, COUNT(*) as sl')
            ->groupBy('trang_thai')
            ->pluck('sl', 'trang_thai')
            ->toArray();

        $trangThaiStats = [
            ['key' => 'Pending', 'label' => 'Chờ xử lý / TT', 'count' => (int) ($demTrangThai['Pending'] ?? 0), 'color' => '#d97706'],
            ['key' => 'Processing', 'label' => 'Đang xử lý', 'count' => (int) ($demTrangThai['Processing'] ?? 0), 'color' => '#2563eb'],
            ['key' => 'Shipped', 'label' => 'Đã giao hàng', 'count' => (int) ($demTrangThai['Shipped'] ?? 0), 'color' => '#16a34a'],
            ['key' => 'Cancelled', 'label' => 'Đã hủy', 'count' => (int) ($demTrangThai['Cancelled'] ?? 0), 'color' => '#dc2626'],
        ];

        $dsSp = SanPham::with('danhMuc')->orderByDesc('id')->paginate(10, ['*'], 'trang')->withQueryString();
        $dsDon = DonHang::with('nguoiDung')
            ->withSum('chiTiets as tong_mon', 'so_luong')
            ->orderByDesc('ngay_dat')
            ->orderByDesc('id')
            ->get();
        $dsLh = LienHe::orderByDesc('ngay_gui')->orderByDesc('id')->get();
        $dsMaGiam = MaGiamGia::with('donHang')->orderByDesc('id')->get();
        $tongMaGiam = $dsMaGiam->count();
        $dsKhachHang = NguoiDung::withCount('donHangs')
            ->withSum(['donHangs as tong_chi_tieu' => fn($q) => $q->where('trang_thai', '<>', 'Cancelled')], 'tong_tien')
            ->orderByDesc('id')
            ->get();
        $dsSepay = GiaoDichSepay::with('donHang')->orderByDesc('id')->get();

        return view('admin.index', compact(
            'tab', 'tongDoanhThu', 'tongDon', 'tongSp', 'tongLh', 'tongKh', 'tongSepay', 'tongTienSepay',
            'spSapHet', 'doanhThuTheoNgay', 'trangThaiStats',
            'dsSp', 'dsDon', 'dsLh', 'dsMaGiam', 'tongMaGiam', 'dsKhachHang', 'dsSepay'
        ));
    }

    public function doiTrangThai(Request $request)
    {
        $donId = filter_var($request->input('don_id', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $trangThai = (string) $request->input('trang_thai', '');
        $choPhep = ['Pending', 'Processing', 'Shipped', 'Cancelled'];

        if ($donId !== false && in_array($trangThai, $choPhep, true)) {
            try {
                $this->donHangService->capNhatTrangThai($donId, $trangThai);
                $don = DonHang::find($donId);
                $nhan = AuraHelper::nhanTrangThaiDon($trangThai, $don?->phuong_thuc ?? '');
                $flash = "Đã cập nhật trạng thái đơn #" . ($don?->ma_don ?? $donId) . " thành {$nhan}.";

                if ($request->expectsJson()) {
                    $badgeClass = in_array($trangThai, ['Processing', 'Shipped'], true)
                        ? 'badge-green'
                        : ($trangThai === 'Cancelled' ? 'badge-red' : 'badge-amber');
                    return response()->json([
                        'ok'          => true,
                        'don_id'      => $donId,
                        'trang_thai'  => $trangThai,
                        'nhan'        => $nhan,
                        'badge_class' => $badgeClass,
                        'thong_bao'   => $flash,
                    ]);
                }

                return redirect()->route('admin.index', ['tab' => 'don-hang'])->with('flash', $flash);
            } catch (RuntimeException $e) {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'loi' => $e->getMessage()], 422);
                }
                return redirect()->route('admin.index', ['tab' => 'don-hang'])->with('flash', $e->getMessage());
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'loi' => 'Dữ liệu cập nhật không hợp lệ.'], 422);
        }

        return redirect()->route('admin.index', ['tab' => 'don-hang']);
    }

    public function taoMaGiam(Request $request)
    {
        $maInput = $this->maGiamGiaService->chuanHoa((string) $request->input('ma', ''));
        $ma = $maInput !== '' ? $maInput : $this->maGiamGiaService->taoNgauNhien();
        $loai = (string) $request->input('loai', 'phan_tram');
        $giaTri = filter_var($request->input('gia_tri', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $giamToiDa = filter_var($request->input('giam_toi_da', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000]]);
        $donToiThieu = filter_var($request->input('don_toi_thieu', '0'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'default' => 0]]);
        $ngayHetHan = trim((string) $request->input('ngay_het_han', ''));
        $phamVi = (string) $request->input('pham_vi', 'moi_nguoi');
        $gioiHanLuot = $phamVi === 'mot_nguoi' ? 1 : null;

        if (!preg_match('/^[A-Z0-9_-]{3,32}$/', $ma)) {
            $flash = 'Mã giảm giá chỉ gồm chữ in hoa, số, dấu - hoặc _ (3–32 ký tự).';
        } elseif (!in_array($loai, ['phan_tram', 'so_tien'], true)) {
            $flash = 'Loại giảm giá không hợp lệ.';
        } elseif ($giaTri === false || ($loai === 'phan_tram' && $giaTri > 100)) {
            $flash = $loai === 'phan_tram' ? 'Phần trăm giảm phải từ 1 đến 100.' : 'Số tiền giảm phải lớn hơn 0.';
        } else {
            try {
                MaGiamGia::create([
                    'ma'            => $ma,
                    'loai'          => $loai,
                    'gia_tri'       => $giaTri,
                    'giam_toi_da'   => ($loai === 'phan_tram' && $giamToiDa !== false) ? $giamToiDa : null,
                    'don_toi_thieu' => $donToiThieu,
                    'gioi_han_luot' => $gioiHanLuot,
                    'ngay_het_han'  => $ngayHetHan !== '' ? $ngayHetHan : null,
                ]);
                $moTa = $gioiHanLuot === 1 ? 'chỉ 1 người dùng duy nhất' : 'mỗi tài khoản dùng 1 lần';
                $flash = "Đã tạo mã giảm giá $ma ($moTa).";
            } catch (QueryException) {
                $flash = 'Mã giảm giá này đã tồn tại, hãy chọn mã khác.';
            }
        }

        return redirect()->route('admin.index', ['tab' => 'ma-giam-gia'])->with('flash', $flash);
    }

    public function xoaMaGiam(Request $request)
    {
        $maId = filter_var($request->input('ma_id', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($maId !== false) {
            $deleted = MaGiamGia::where('id', $maId)->where('so_luot_da_dung', 0)->where('da_su_dung', false)->delete();
            $flash = $deleted === 1 ? 'Đã xóa mã giảm giá.' : 'Không thể xóa mã đã có người sử dụng.';
            return redirect()->route('admin.index', ['tab' => 'ma-giam-gia'])->with('flash', $flash);
        }
        return redirect()->route('admin.index', ['tab' => 'ma-giam-gia']);
    }

    public function createProduct()
    {
        $dsDanhMuc = DanhMuc::orderBy('ten')->get();
        return view('admin.products.create', compact('dsDanhMuc'));
    }

    public function storeProduct(Request $request)
    {
        $validated = $this->validateProduct($request);

        try {
            $tenAnh = $this->cloudinaryService->uploadAnh($request->file('anh'));
            unset($validated['anh'], $validated['anh_phu']);
            if (empty($validated['sku'])) {
                $validated['sku'] = 'AS-' . strtoupper(bin2hex(random_bytes(4)));
            }
            if (empty($validated['gioi_tinh'])) {
                $validated['gioi_tinh'] = 'Unisex';
            }
            $sp = SanPham::create(array_merge($validated, ['anh' => $tenAnh]));

            $thuTu = 1;
            foreach ((array) $request->file('anh_phu', []) as $filePhu) {
                $duongDanPhu = $this->cloudinaryService->uploadAnh($filePhu);
                if ($duongDanPhu !== null) {
                    AnhSanPham::create([
                        'san_pham_id' => $sp->id,
                        'duong_dan'   => $duongDanPhu,
                        'thu_tu'      => $thuTu++,
                    ]);
                }
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['anh' => $e->getMessage()]);
        }

        return redirect()->route('admin.index', ['tab' => 'san-pham'])
            ->with('flash', "Đã thêm sản phẩm mới #{$sp->id} ({$sp->ten}).");
    }

    public function editProduct(Request $request, ?int $id = null)
    {
        $spId = $id ?? filter_var($request->query('id', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $sp = $spId ? SanPham::with('anhs')->find($spId) : null;
        if ($sp === null) {
            abort(404);
        }
        $dsDanhMuc = DanhMuc::orderBy('ten')->get();

        return view('admin.products.edit', compact('sp', 'dsDanhMuc'));
    }

    public function updateProduct(Request $request, int $id)
    {
        $sp = SanPham::findOrFail($id);
        $validated = $this->validateProduct($request, $sp->id);

        try {
            $anhMoi = $sp->anh;
            if ($request->hasFile('anh')) {
                $anhMoi = $this->cloudinaryService->uploadAnh($request->file('anh')) ?? $sp->anh;
            }

            unset($validated['anh'], $validated['anh_phu']);
            if (empty($validated['sku'])) {
                $validated['sku'] = $sp->sku;
            }
            if (empty($validated['gioi_tinh'])) {
                $validated['gioi_tinh'] = $sp->gioi_tinh ?: 'Unisex';
            }
            $sp->update(array_merge($validated, ['anh' => $anhMoi]));

            $xoaIds = array_filter(array_map('intval', (array) $request->input('xoa_anh_phu', [])));
            if (!empty($xoaIds)) {
                AnhSanPham::where('san_pham_id', $sp->id)->whereIn('id', $xoaIds)->delete();
            }

            $thuTu = (int) AnhSanPham::where('san_pham_id', $sp->id)->max('thu_tu') + 1;
            foreach ((array) $request->file('anh_phu', []) as $filePhu) {
                $duongDanPhu = $this->cloudinaryService->uploadAnh($filePhu);
                if ($duongDanPhu !== null) {
                    AnhSanPham::create([
                        'san_pham_id' => $sp->id,
                        'duong_dan'   => $duongDanPhu,
                        'thu_tu'      => $thuTu++,
                    ]);
                }
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['anh' => $e->getMessage()]);
        }

        return redirect()->route('admin.index', ['tab' => 'san-pham'])
            ->with('flash', "Đã cập nhật sản phẩm #{$sp->id} ({$sp->ten}).");
    }

    public function destroyProduct(Request $request)
    {
        $id = filter_var($request->input('id', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return redirect()->route('admin.index')->with('flash', 'Mã sản phẩm không hợp lệ.');
        }

        try {
            $deleted = SanPham::where('id', $id)->delete();
            $flash = $deleted > 0 ? "Đã xóa sản phẩm #$id." : "Không tìm thấy sản phẩm #$id.";
        } catch (QueryException) {
            $flash = "Không thể xóa sản phẩm #$id vì đã có trong đơn hàng của khách.";
        }

        return redirect()->route('admin.index')->with('flash', $flash);
    }

    private function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'sku'     => strtoupper(trim((string) $request->input('sku', ''))),
            'ten'     => trim((string) $request->input('ten', '')),
            'kich_co' => trim((string) $request->input('kich_co', '')),
        ]);

        return $request->validate([
            'ten'         => ['required', 'string', 'min:2', 'max:200'],
            'sku'         => ['nullable', 'string', 'max:40', Rule::unique('san_pham', 'sku')->ignore($ignoreId)],
            'danh_muc_id' => ['required', 'integer', 'exists:danh_muc,id'],
            'gioi_tinh'   => ['nullable', 'string', Rule::in(['Women', 'Men', 'Unisex'])],
            'gia'         => ['required', 'integer', 'min:1000'],
            'ton_kho'     => ['required', 'integer', 'min:0', 'max:9999'],
            'kich_co'     => ['nullable', 'string', 'max:50'],
            'mau_sac'     => ['nullable', 'string', 'max:100'],
            'anh'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'anh_phu'     => ['nullable', 'array', 'max:20'],
            'anh_phu.*'   => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'mo_ta'       => ['nullable', 'string', 'max:2000'],
        ], [
            'ten.required'         => 'Tên sản phẩm phải dài từ 2 – 200 ký tự',
            'ten.min'              => 'Tên sản phẩm phải dài từ 2 – 200 ký tự',
            'ten.max'              => 'Tên sản phẩm phải dài từ 2 – 200 ký tự',
            'sku.required'         => 'Mã SKU bắt buộc (tối đa 40 ký tự)',
            'sku.unique'           => 'Mã SKU này đã tồn tại, vui lòng chọn mã khác',
            'danh_muc_id.exists'   => 'Vui lòng chọn một danh mục hợp lệ',
            'gioi_tinh.in'         => 'Giới tính không hợp lệ',
            'gia.integer'          => 'Giá phải là số nguyên từ 1.000₫ trở lên',
            'gia.min'              => 'Giá phải là số nguyên từ 1.000₫ trở lên',
            'ton_kho.integer'      => 'Tồn kho phải từ 0 – 9999',
            'ton_kho.min'          => 'Tồn kho phải từ 0 – 9999',
            'ton_kho.max'          => 'Tồn kho phải từ 0 – 9999',
            'anh.image'            => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WebP',
            'anh.mimes'            => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WebP',
            'anh.max'              => 'Ảnh không được vượt quá 2 MB',
            'mo_ta.max'            => 'Mô tả tối đa 2000 ký tự',
        ]);
    }
}
