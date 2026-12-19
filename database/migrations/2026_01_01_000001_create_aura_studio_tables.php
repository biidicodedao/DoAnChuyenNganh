<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nguoi_dung', function (Blueprint $table) {
            $table->id();
            $table->string('email', 255)->unique();
            $table->string('ho_ten', 100);
            $table->string('mat_khau', 255);
            $table->string('vai_tro', 20)->default('khach_hang');
            $table->dateTime('email_xac_thuc_luc')->nullable();
            $table->dateTime('ngay_tao')->useCurrent();
        });

        Schema::create('danh_muc', function (Blueprint $table) {
            $table->id();
            $table->string('ten', 100);
            $table->string('slug', 100)->unique();
        });

        Schema::create('san_pham', function (Blueprint $table) {
            $table->id();
            $table->foreignId('danh_muc_id')->constrained('danh_muc')->restrictOnDelete();
            $table->string('sku', 40)->unique();
            $table->string('ten', 200)->index('idx_ten');
            $table->string('gioi_tinh', 20)->default('Women');
            $table->unsignedInteger('gia');
            $table->unsignedInteger('gia_goc')->nullable();
            $table->unsignedInteger('ton_kho')->default(0);
            $table->string('kich_co', 50)->default('S,M,L,XL');
            $table->string('mau_sac', 100)->default('#171717,#D7D0C6');
            $table->string('anh', 255)->nullable();
            $table->text('mo_ta')->nullable();
            $table->boolean('noi_bat')->default(false);
            $table->dateTime('ngay_tao')->useCurrent();

            $table->index(['danh_muc_id', 'gia'], 'idx_danh_muc_gia');
        });

        Schema::create('don_hang', function (Blueprint $table) {
            $table->id();
            $table->string('ma_don', 30)->unique();
            $table->foreignId('nguoi_dung_id')->constrained('nguoi_dung')->restrictOnDelete();
            $table->string('ho_ten', 100);
            $table->string('sdt', 20);
            $table->string('dia_chi', 255);
            $table->string('tinh_thanh', 80)->default('Đà Nẵng');
            $table->string('ghi_chu', 500)->nullable();
            $table->string('phuong_thuc', 20)->default('COD');
            $table->string('trang_thai', 20)->default('Pending');
            $table->string('ma_giam_gia', 32)->nullable();
            $table->unsignedInteger('so_tien_giam')->default(0);
            $table->unsignedInteger('tong_tien')->default(0);
            $table->dateTime('ngay_dat')->useCurrent();

            $table->index(['nguoi_dung_id', 'ngay_dat'], 'idx_nguoi_dung_ngay');
        });

        Schema::create('chi_tiet_don', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_hang_id')->constrained('don_hang')->cascadeOnDelete();
            $table->foreignId('san_pham_id')->constrained('san_pham')->restrictOnDelete();
            $table->string('kich_co', 10)->default('M');
            $table->string('mau_sac', 30)->default('#171717');
            $table->unsignedSmallInteger('so_luong');
            $table->unsignedInteger('don_gia');

            $table->unique(['don_hang_id', 'san_pham_id', 'kich_co', 'mau_sac'], 'uq_don_sp_bien_the');
        });

        Schema::create('lien_he', function (Blueprint $table) {
            $table->id();
            $table->string('ho_ten', 100);
            $table->string('email', 255);
            $table->string('sdt', 20);
            $table->text('noi_dung');
            $table->string('anh', 255)->nullable();
            $table->dateTime('ngay_gui')->useCurrent();
        });

        Schema::create('dang_nhap_sai', function (Blueprint $table) {
            $table->id();
            $table->string('email', 255);
            $table->string('ip', 45);
            $table->dateTime('thoi_gian')->useCurrent();

            $table->index(['email', 'thoi_gian'], 'idx_email_thoi_gian');
        });

        Schema::create('giao_dich_sepay', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sepay_id')->unique();
            $table->foreignId('don_hang_id')->nullable()->constrained('don_hang')->nullOnDelete();
            $table->string('ma_don', 20)->nullable();
            $table->string('cong_thanh_toan', 50)->nullable();
            $table->unsignedInteger('so_tien')->default(0);
            $table->text('noi_dung')->nullable();
            $table->string('ma_tham_chieu', 100)->nullable();
            $table->dateTime('ngay_giao_dich')->nullable();
            $table->dateTime('ngay_nhan')->useCurrent();
        });

        Schema::create('ma_giam_gia', function (Blueprint $table) {
            $table->id();
            $table->string('ma', 32)->unique();
            $table->string('loai', 20)->default('phan_tram');
            $table->unsignedInteger('gia_tri');
            $table->unsignedInteger('giam_toi_da')->nullable();
            $table->unsignedInteger('don_toi_thieu')->default(0);
            $table->unsignedInteger('gioi_han_luot')->nullable();
            $table->unsignedInteger('so_luot_da_dung')->default(0);
            $table->boolean('da_su_dung')->default(false);
            $table->foreignId('don_hang_id')->nullable()->constrained('don_hang')->nullOnDelete();
            $table->date('ngay_het_han')->nullable();
            $table->dateTime('ngay_tao')->useCurrent();
            $table->dateTime('ngay_su_dung')->nullable();
        });

        Schema::create('su_dung_ma_giam', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ma_giam_gia_id')->constrained('ma_giam_gia')->cascadeOnDelete();
            $table->foreignId('nguoi_dung_id')->constrained('nguoi_dung')->cascadeOnDelete();
            $table->foreignId('don_hang_id')->nullable()->constrained('don_hang')->nullOnDelete();
            $table->dateTime('ngay_su_dung')->useCurrent();

            $table->unique(['ma_giam_gia_id', 'nguoi_dung_id'], 'uq_ma_giam_nguoi_dung');
        });

        Schema::create('ma_otp', function (Blueprint $table) {
            $table->id();
            $table->string('email', 255);
            $table->string('loai', 30);
            $table->string('ma_hash', 255);
            $table->unsignedTinyInteger('so_lan_sai')->default(0);
            $table->dateTime('het_han_luc');
            $table->dateTime('da_dung_luc')->nullable();
            $table->dateTime('ngay_tao')->useCurrent();

            $table->index(['email', 'loai'], 'idx_otp_email_loai');
        });

        Schema::create('anh_san_pham', function (Blueprint $table) {
            $table->id();
            $table->foreignId('san_pham_id')->constrained('san_pham')->cascadeOnDelete();
            $table->string('duong_dan', 500);
            $table->unsignedSmallInteger('thu_tu')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anh_san_pham');
        Schema::dropIfExists('ma_otp');
        Schema::dropIfExists('su_dung_ma_giam');
        Schema::dropIfExists('ma_giam_gia');
        Schema::dropIfExists('giao_dich_sepay');
        Schema::dropIfExists('dang_nhap_sai');
        Schema::dropIfExists('lien_he');
        Schema::dropIfExists('chi_tiet_don');
        Schema::dropIfExists('don_hang');
        Schema::dropIfExists('san_pham');
        Schema::dropIfExists('danh_muc');
        Schema::dropIfExists('nguoi_dung');
    }
};
