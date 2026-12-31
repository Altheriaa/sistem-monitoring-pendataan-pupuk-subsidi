<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_rdkk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelompok_tani_id')->constrained('kelompok_tani');
            $table->unsignedSmallInteger('tahun');
            $table->string('komoditas');
            $table->string('sumber')->default('manual');
            $table->string('status')->default('draf');
            $table->json('total_kertas')->nullable();
            $table->string('file_foto')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['kelompok_tani_id', 'tahun', 'komoditas']);
        });

        Schema::create('keanggotaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petani_id')->constrained('petani');
            $table->foreignId('kelompok_tani_id')->constrained('kelompok_tani');
            $table->unsignedSmallInteger('tahun');
            $table->timestamps();
            $table->unique(['petani_id', 'kelompok_tani_id', 'tahun']);
        });

        Schema::create('rdkk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dokumen_id')->constrained('dokumen_rdkk')->cascadeOnDelete();
            $table->foreignId('keanggotaan_id')->constrained('keanggotaan');
            $table->string('subsektor')->nullable();
            $table->string('komoditas');
            $table->decimal('luas_ha', 6, 3);
            $table->timestamps();
            $table->unique(['keanggotaan_id', 'komoditas']);
        });

        Schema::create('alokasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rdkk_id')->constrained('rdkk')->cascadeOnDelete();
            $table->foreignId('jenis_pupuk_id')->constrained('jenis_pupuk');
            $table->unsignedTinyInteger('musim_tanam');
            $table->unsignedInteger('kebutuhan_kg');
            $table->unsignedInteger('alokasi_kg')->nullable();
            $table->timestamps();
            $table->unique(['rdkk_id', 'jenis_pupuk_id', 'musim_tanam']);
        });

        Schema::create('penebusan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alokasi_id')->constrained('alokasi');
            $table->date('tanggal_tebus');
            $table->unsignedInteger('jumlah_kg');
            $table->string('no_bukti')->nullable()->index();
            $table->string('foto_nota')->nullable();
            $table->string('status')->default('tercatat');
            $table->text('alasan')->nullable();
            $table->text('alasan_sanggah')->nullable();
            $table->text('penjelasan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('petani_id')->constrained('petani');
            $table->string('jenis');
            $table->foreignId('kelompok_tani_id')->nullable()->constrained('kelompok_tani');
            $table->unsignedSmallInteger('tahun');
            $table->json('detail')->nullable();
            $table->string('status')->default('diajukan')->index();
            $table->timestamps();
        });

        Schema::create('verifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->string('tahap');
            $table->string('keputusan');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi');
        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('penebusan');
        Schema::dropIfExists('alokasi');
        Schema::dropIfExists('rdkk');
        Schema::dropIfExists('keanggotaan');
        Schema::dropIfExists('dokumen_rdkk');
    }
};
