<?php

namespace App\Http\Controllers;

use App\Models\DonHang;
use App\Models\SanPham;
use App\Services\GioHangService;
use App\Services\MaGiamGiaService;
use App\Services\SepayService;
use App\Support\AuraHelper;
use Illuminate\Http\Request;
use RuntimeException;

class ApiController extends Controller
{
    public function __construct(
        private GioHangService $gio,
        private MaGiamGiaService $maGiamGiaService,
        private SepayService $sepayService,
    ) {
    }

    public function sanPham(Request $request)
    {
        if ($request->has('id')) {
            $rawId = $request->query('id');
            if (!is_string($rawId)) {
                return response()->json(['loi' => 'Tham số id không hợp lệ'], 400);
            }
            $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                return response()->json(['loi' => 'Tham số id phải là số nguyên dương'], 400);
            }
            $sp = SanPham::with('danhMuc')->find($id);
            if ($sp === null) {
                return response()->json(['loi' => 'Không tìm thấy sản phẩm'], 404);
            }
            return response()->json(['du_lieu' => $sp]);
        }

        $q = trim((string) $request->query('q', ''));
        $query = SanPham::with('danhMuc');
        if ($q !== '') {
            $escaped = addcslashes($q, '%_\\');
            $query->where('ten', 'like', "%{$escaped}%");
        }
        $tong = (clone $query)->count();
        $ds = $query->orderByDesc('id')->limit(12)->get();

        return response()->json([
            'tong'    => $tong,
            'du_lieu' => $ds,
        ]);
    }

    public function gioHangGet()
    {
        [$mucGio, $dsSp] = $this->gio->donSachKhongTonTai();
        $items = [];
        foreach ($mucGio as $khoa => $muc) {
            $sp = $dsSp->get((int) $muc['san_pham_id']);
            if ($sp === null) {
                continue;
            }
            $items[] = [
                'khoa'     => $khoa,
                'san_pham' => $sp,
                'kich_co'  => $muc['kich_co'],
                'mau_sac'  => $muc['mau_sac'],
                'so_luong' => (int) $muc['so_luong'],
            ];
        }

        return response()->json([
            'so_mon'    => $this->gio->soMon(),
            'tong_tien' => $this->gio->tongTien(),
            'du_lieu'   => $items,
        ]);
    }

    public function gioHangPost(Request $request)
    {
        $data = $request->json()->all();
        if (!is_array($data) || empty($data)) {
            $data = json_decode($request->getContent() ?: '', true);
        }
        if (!is_array($data)) {
            return response()->json(['loi' => 'Thân yêu cầu phải là JSON hợp lệ'], 400);
        }

        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $sl = filter_var($data['sl'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);

        if ($id === false) {
            return response()->json(['loi' => 'Mã sản phẩm không hợp lệ'], 422);
        }
        if ($sl === false) {
            return response()->json(['loi' => 'Số lượng phải là số nguyên từ 1 đến 99'], 422);
        }

        $sp = SanPham::find($id);
        if ($sp === null) {
            return response()->json(['loi' => 'Không tìm thấy sản phẩm'], 404);
        }

        $daCoTrongGio = $this->gio->soLuongSanPham($sp->id);
        if ($daCoTrongGio + $sl > $sp->ton_kho) {
            $conLai = max(0, $sp->ton_kho - $daCoTrongGio);
            return response()->json([
                'loi' => "Sản phẩm chỉ còn {$sp->ton_kho} món trong kho (đã có {$daCoTrongGio} trong giỏ, thêm tối đa {$conLai})",
            ], 422);
        }

        $kichCoReq = is_string($data['kich_co'] ?? null) ? $data['kich_co'] : '';
        $mauSacReq = is_string($data['mau_sac'] ?? null) ? $data['mau_sac'] : '';
        $szList = $sp->danhSachKichCo();
        $kichCo = in_array($kichCoReq, $szList, true) ? $kichCoReq : ($szList[0] ?? '');
        $mauSac = in_array($mauSacReq, $sp->danhSachMauSac(), true) ? $mauSacReq : ($sp->danhSachMauSac()[0] ?? '#171717');

        $this->gio->them($sp->id, $sl, $kichCo, $mauSac);

        return response()->json([
            'thong_bao' => "Đã thêm {$sp->ten} vào giỏ hàng",
            'so_mon'    => $this->gio->soMon(),
        ]);
    }

    public function kiemTraMaGiam(Request $request)
    {
        if ($request->user() === null) {
            return response()->json(['loi' => 'Vui lòng đăng nhập để áp dụng mã giảm giá'], 401);
        }

        $ma = (string) ($request->input('ma') ?? '');
        $tong = $this->gio->tongTien();

        if ($tong <= 0) {
            return response()->json(['loi' => 'Giỏ hàng đang trống'], 422);
        }

        try {
            $kq = $this->maGiamGiaService->kiemTra($ma, $tong, false, (int) $request->user()->id);
            return response()->json([
                'ok'            => true,
                'ma'            => $kq['coupon']->ma,
                'so_tien_giam'  => $kq['so_tien_giam'],
                'tong_sau_giam' => $kq['tong_sau_giam'],
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['loi' => $e->getMessage()], 422);
        }
    }

    public function kiemTraThanhToan(Request $request)
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['loi' => 'Chưa đăng nhập'], 401);
        }

        $id = filter_var($request->query('id', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return response()->json(['loi' => 'Mã đơn hàng không hợp lệ'], 422);
        }

        $don = DonHang::where('id', $id)->where('nguoi_dung_id', $user->id)->first();
        if ($don === null) {
            return response()->json(['loi' => 'Không tìm thấy đơn hàng'], 404);
        }

        $daThanhToan = $don->phuong_thuc === 'BANK_TRANSFER'
            && in_array($don->trang_thai, ['Processing', 'Shipped'], true);

        return response()->json([
            'id'            => (int) $don->id,
            'ma_don'        => $don->ma_don,
            'trang_thai'    => $don->trang_thai,
            'da_thanh_toan' => $daThanhToan,
        ]);
    }

    public function sepayWebhook(Request $request)
    {
        if (!$this->sepayService->xacThucWebhook($request)) {
            AuraHelper::ghiLogBaoMat('sepay_sai_api_key', ['ip' => $request->ip()]);
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = json_decode($request->getContent() ?: '', true);
        if (!is_array($data)) {
            return response()->json(['success' => false, 'message' => 'Invalid JSON'], 400);
        }

        return response()->json($this->sepayService->xuLyWebhook($data), 200);
    }
}
