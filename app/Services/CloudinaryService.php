<?php

namespace App\Services;

use App\Support\AuraHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CloudinaryService
{
    public function daCauHinh(): bool
    {
        return trim((string) config('services.cloudinary.cloud_name', '')) !== ''
            && trim((string) config('services.cloudinary.api_key', '')) !== ''
            && trim((string) config('services.cloudinary.api_secret', '')) !== '';
    }

    /**
     * Tải ảnh lên Cloudinary (nếu đã cấu hình) hoặc fallback về public/uploads/.
     */
    public function uploadAnh(?UploadedFile $file, string $folder = 'aura-studio'): ?string
    {
        if ($file === null || !$file->isValid()) {
            return null;
        }

        if (!$this->daCauHinh()) {
            return AuraHelper::luuAnhUpload($file);
        }

        $cloudName = trim((string) config('services.cloudinary.cloud_name'));
        $apiKey    = trim((string) config('services.cloudinary.api_key'));
        $apiSecret = trim((string) config('services.cloudinary.api_secret'));
        $timestamp = time();

        $signature = sha1("folder={$folder}&timestamp={$timestamp}{$apiSecret}");

        try {
            $res = Http::timeout(25)
                ->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName())
                ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
                    'api_key'   => $apiKey,
                    'timestamp' => $timestamp,
                    'folder'    => $folder,
                    'signature' => $signature,
                ]);

            if ($res->successful()) {
                $url = $res->json('secure_url');
                if (is_string($url) && $url !== '') {
                    return $url;
                }
            }

            Log::error('[Cloudinary Upload Failed]', ['status' => $res->status(), 'body' => $res->body()]);
            throw new RuntimeException('Không thể tải ảnh lên Cloudinary. Vui lòng kiểm tra cấu hình hoặc thử lại.');
        } catch (RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('[Cloudinary Exception] ' . $e->getMessage());
            throw new RuntimeException('Lỗi kết nối dịch vụ lưu trữ ảnh Cloudinary.');
        }
    }
}
