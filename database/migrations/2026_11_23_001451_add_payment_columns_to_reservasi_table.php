<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('reservasi', function (Blueprint $table) {
        $table->string('metode_pembayaran')->default('Bayar di Salon')->after('status');
        $table->string('bukti_pembayaran')->nullable()->after('metode_pembayaran');
        $table->enum('status_pembayaran', ['Belum Lunas', 'Menunggu Verifikasi', 'Lunas'])
              ->default('Belum Lunas')
              ->after('bukti_pembayaran');
    });
}

public function down(): void
{
    Schema::table('reservasi', function (Blueprint $table) {
        $table->dropColumn(['metode_pembayaran', 'bukti_pembayaran', 'status_pembayaran']);
    });
}
};
