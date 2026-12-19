<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class AuraHelper
{
    public static function vnd(int|float $tien): string
    {
        return number_format((float) $tien, 0, ',', '.') . '₫';
    }

    public static function lopMau(string $hex): string
    {
        return match (strtoupper(trim($hex))) {
            '#D7D0C6', '#DAD4CA' => 'swatch-stone',
            '#C2B7A3', '#B5A999' => 'swatch-oat',
            '#EEEAE2', '#E9E7E1', '#E6E1D8' => 'swatch-ecru',
            '#827769', '#8C8175', '#867A6E' => 'swatch-taupe',
            '#5B5048' => 'swatch-brown',
            '#6B7280', '#808080', '#9CA3AF' => 'swatch-gray',
            '#252525' => 'swatch-charcoal',
            default => 'swatch-dark',
        };
    }

    public static function tenMau(string $hex): string
    {
        $chuan = strtoupper(trim($hex));
        return match ($chuan) {
            '#D7D0C6', '#DAD4CA' => 'Warm Stone',
            '#C2B7A3', '#B5A999' => 'Oatmeal',
            '#EEEAE2', '#E9E7E1', '#E6E1D8' => 'White',
            '#827769', '#8C8175', '#867A6E' => 'Taupe',
            '#5B5048' => 'Earthy Brown',
            '#6B7280', '#808080', '#9CA3AF' => 'Gray',
            '#252525' => 'Charcoal',
            '#171717', '#000000', '' => 'Black',
            default => $chuan,
        };
    }

    public static function vietQrInfo(): array
    {
        return [
            'bank'    => (string) config('services.vietqr.bank', 'TPB'),
            'account' => (string) config('services.vietqr.account', '13012062204'),
            'name'    => (string) config('services.vietqr.name', 'DINH TRINH NGOC HUNG'),
        ];
    }

    public static function vietQrUrl(int $soTien, string $noiDung): string
    {
        $info = self::vietQrInfo();
        $bank = rawurlencode($info['bank']);
        $acc = rawurlencode($info['account']);
        $query = http_build_query([
            'amount'      => max(1000, $soTien),
            'addInfo'     => $noiDung,
            'accountName' => $info['name'],
        ]);
        return "https://img.vietqr.io/image/{$bank}-{$acc}-compact2.png?{$query}";
    }

    public static function nhanTrangThaiDon(string $trangThai, string $phuongThuc = ''): string
    {
        return match ($trangThai) {
            'Pending'    => $phuongThuc === 'BANK_TRANSFER' ? 'Chờ thanh toán' : 'Chờ xác nhận',
            'Processing' => $phuongThuc === 'BANK_TRANSFER' ? 'Đã thanh toán · Đang xử lý' : 'Đang xử lý',
            'Shipped'    => 'Đã giao hàng',
            'Cancelled'  => 'Đã hủy',
            default      => $trangThai,
        };
    }

    public static function nhanPhuongThucThanhToan(string $phuongThuc): string
    {
        return match ($phuongThuc) {
            'COD'           => 'Thanh toán khi nhận hàng (COD)',
            'BANK_TRANSFER' => 'Chuyển khoản ngân hàng (VietQR)',
            default         => $phuongThuc,
        };
    }

    public static function ghiLogBaoMat(string $suKien, array $chiTiet = []): void
    {
        Log::info("security.{$suKien}", $chiTiet + [
            'ip'  => request()?->ip() ?? '-',
            'uid' => auth()->id(),
        ]);
    }

    public static function luuAnhUpload(?UploadedFile $file): ?string
    {
        if ($file === null || !$file->isValid()) {
            return null;
        }
        $ext = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => $file->extension() ?: 'jpg',
        };
        $tenTep = bin2hex(random_bytes(16)) . '.' . $ext;
        $dir = public_path('uploads');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file->move($dir, $tenTep);
        return $tenTep;
    }

    public static function tinhThanhVietNam(): array
    {
        return [
            'Thành phố Hà Nội', 'Thành phố Hồ Chí Minh', 'Thành phố Đà Nẵng',
            'Thành phố Hải Phòng', 'Thành phố Cần Thơ', 'Thành phố Huế',
            'An Giang', 'Bà Rịa - Vũng Tàu', 'Bắc Giang', 'Bắc Kạn', 'Bạc Liêu',
            'Bắc Ninh', 'Bến Tre', 'Bình Định', 'Bình Dương', 'Bình Phước',
            'Bình Thuận', 'Cà Mau', 'Cao Bằng', 'Đắk Lắk', 'Đắk Nông',
            'Điện Biên', 'Đồng Nai', 'Đồng Tháp', 'Gia Lai', 'Hà Giang',
            'Hà Nam', 'Hà Tĩnh', 'Hải Dương', 'Hậu Giang', 'Hòa Bình',
            'Hưng Yên', 'Khánh Hòa', 'Kiên Giang', 'Kon Tum', 'Lai Châu',
            'Lâm Đồng', 'Lạng Sơn', 'Lào Cai', 'Long An', 'Nam Định',
            'Nghệ An', 'Ninh Bình', 'Ninh Thuận', 'Phú Thọ', 'Phú Yên',
            'Quảng Bình', 'Quảng Nam', 'Quảng Ngãi', 'Quảng Ninh', 'Quảng Trị',
            'Sóc Trăng', 'Sơn La', 'Tây Ninh', 'Thái Bình', 'Thái Nguyên',
            'Thanh Hóa', 'Tiền Giang', 'Trà Vinh', 'Tuyên Quang', 'Vĩnh Long',
            'Vĩnh Phúc', 'Yên Bái',
        ];
    }
}
