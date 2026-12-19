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
        $coSan = match ($chuan) {
            '#D7D0C6', '#DAD4CA' => 'Be đá',
            '#C2B7A3', '#B5A999' => 'Khaki',
            '#EEEAE2', '#E9E7E1', '#E6E1D8' => 'Kem',
            '#FFFFFF', '#FFF' => 'Trắng',
            '#827769', '#8C8175', '#867A6E' => 'Nâu đất',
            '#5B5048' => 'Nâu đậm',
            '#6B7280', '#808080', '#9CA3AF', '#ADB0B8' => 'Xám',
            '#252525' => 'Xám than',
            '#171717', '#000000', '' => 'Đen',
            default => null,
        };
        if ($coSan !== null) {
            return $coSan;
        }
        return self::doanTenMauTiengViet($chuan);
    }

    private static function doanTenMauTiengViet(string $hex): string
    {
        if (!preg_match('/^#([A-F0-9]{6})$/', $hex, $m)) {
            return $hex !== '' ? $hex : 'Đen';
        }
        $r = hexdec(substr($m[1], 0, 2)) / 255;
        $g = hexdec(substr($m[1], 2, 2)) / 255;
        $b = hexdec(substr($m[1], 4, 2)) / 255;

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $d = $max - $min;

        if ($d < 0.08) {
            if ($l < 0.18) {
                return 'Đen';
            }
            if ($l > 0.88) {
                return 'Trắng';
            }
            return 'Xám';
        }

        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        if ($s < 0.15) {
            return $l > 0.7 ? 'Xám nhạt' : 'Xám';
        }

        $h = match ($max) {
            $r => (($g - $b) / $d) + ($g < $b ? 6 : 0),
            $g => (($b - $r) / $d) + 2,
            default => (($r - $g) / $d) + 4,
        };
        $deg = $h * 60;

        if ($deg < 18 || $deg >= 340) {
            return $l > 0.65 ? 'Hồng' : 'Đỏ';
        }
        if ($deg < 42) {
            return $l < 0.38 ? 'Nâu' : 'Cam';
        }
        if ($deg < 70) {
            return 'Vàng';
        }
        if ($deg < 165) {
            return 'Xanh lá';
        }
        if ($deg < 255) {
            return $l < 0.35 ? 'Xanh navy' : 'Xanh dương';
        }
        if ($deg < 305) {
            return 'Tím';
        }
        return 'Hồng';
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
