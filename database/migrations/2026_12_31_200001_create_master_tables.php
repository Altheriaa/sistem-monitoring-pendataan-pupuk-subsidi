<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('desa', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('kecamatan');
            $table->timestamps();
        });

        Schema::create('jenis_pupuk', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('petani', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->constrained('desa');
            $table->char('nik', 16)->unique();
            $table->string('nama');
            $table->string('no_hp')->nullable();
            $table->string('status')->default('aktif');
            $table->timestamps();
        });

        Schema::create('kelompok_tani', function (Blueprint $table) {
            $table->id();
            $table->foreignId('desa_id')->constrained('desa');
            $table->string('kode')->unique();
            $table->string('nama');
            $table->foreignId('ketua_id')->nullable()->constrained('petani')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('petani_id')->references('id')->on('petani')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['petani_id']);
        });
        Schema::dropIfExists('kelompok_tani');
        Schema::dropIfExists('petani');
        Schema::dropIfExists('jenis_pupuk');
        Schema::dropIfExists('desa');
        Schema::dropIfExists('pengaturan');
    }
};
