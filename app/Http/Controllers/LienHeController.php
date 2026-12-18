<?php

namespace App\Http\Controllers;

use App\Models\LienHe;
use App\Support\AuraHelper;
use Illuminate\Http\Request;

class LienHeController extends Controller
{
    public function create()
    {
        return view('lien-he.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ho_ten'   => ['required', 'string', 'min:2', 'max:100'],
            'email'    => ['required', 'email', 'max:255'],
            'sdt'      => ['required', 'string', function ($attr, $val, $fail) {
                if (!preg_match('/^0[0-9]{8,10}$/', preg_replace('/\s+/', '', (string) $val))) {
                    $fail('Số điện thoại không hợp lệ');
                }
            }],
            'noi_dung' => ['required', 'string', 'min:5', 'max:2000'],
            'anh'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'ho_ten.required'   => 'Họ tên phải từ 2 – 100 ký tự',
            'ho_ten.min'        => 'Họ tên phải từ 2 – 100 ký tự',
            'ho_ten.max'        => 'Họ tên phải từ 2 – 100 ký tự',
            'email.required'    => 'Địa chỉ email không hợp lệ',
            'email.email'       => 'Địa chỉ email không hợp lệ',
            'sdt.required'      => 'Số điện thoại không hợp lệ',
            'noi_dung.required' => 'Nội dung phải từ 5 – 2000 ký tự',
            'noi_dung.min'      => 'Nội dung phải từ 5 – 2000 ký tự',
            'noi_dung.max'      => 'Nội dung phải từ 5 – 2000 ký tự',
            'anh.image'         => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WebP',
            'anh.mimes'         => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WebP',
            'anh.max'           => 'Ảnh không được vượt quá 2 MB',
        ]);

        $tenAnh = AuraHelper::luuAnhUpload($request->file('anh'));

        LienHe::create([
            'ho_ten'   => trim($validated['ho_ten']),
            'email'    => trim($validated['email']),
            'sdt'      => trim($validated['sdt']),
            'noi_dung' => trim($validated['noi_dung']),
            'anh'      => $tenAnh,
        ]);

        return redirect()->route('lien-he.create')
            ->with('flash', 'Đã gửi liên hệ thành công, cảm ơn bạn đã phản hồi!');
    }
}
