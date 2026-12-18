<?php

namespace App\Http\Middleware;

use App\Support\AuraHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('dang-nhap');
        }
        if (!$user->laQuanTri()) {
            AuraHelper::ghiLogBaoMat('cam_truy_cap', ['trang' => $request->fullUrl()]);
            abort(403, 'Chức năng này chỉ dành cho Quản trị viên.');
        }

        return $next($request);
    }
}
