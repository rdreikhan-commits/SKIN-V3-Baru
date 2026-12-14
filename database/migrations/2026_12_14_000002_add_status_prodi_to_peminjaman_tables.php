<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('peminjaman_tempat') && ! Schema::hasColumn('peminjaman_tempat', 'status_prodi')) {
            Schema::table('peminjaman_tempat', function (Blueprint $table) {
                $table->string('status_prodi')->nullable()->after('file_persetujuan_prodi');
            });
        }

        if (Schema::hasTable('peminjaman_barang') && ! Schema::hasColumn('peminjaman_barang', 'status_prodi')) {
            Schema::table('peminjaman_barang', function (Blueprint $table) {
                $table->string('status_prodi')->nullable()->after('file_persetujuan_prodi');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('peminjaman_tempat') && Schema::hasColumn('peminjaman_tempat', 'status_prodi')) {
            Schema::table('peminjaman_tempat', function (Blueprint $table) {
                $table->dropColumn('status_prodi');
            });
        }

        if (Schema::hasTable('peminjaman_barang') && Schema::hasColumn('peminjaman_barang', 'status_prodi')) {
            Schema::table('peminjaman_barang', function (Blueprint $table) {
                $table->dropColumn('status_prodi');
            });
        }
    }
};
