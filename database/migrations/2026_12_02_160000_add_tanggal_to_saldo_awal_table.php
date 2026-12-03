<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saldo_awal', function (Blueprint $table) {
            $table->date('tanggal')->nullable()->after('nominal')
                ->comment('Tanggal acuan: transaksi pada/tanggal ini dianggap sudah termasuk saldo awal (tidak dihitung ulang)');
        });
    }

    public function down(): void
    {
        Schema::table('saldo_awal', function (Blueprint $table) {
            $table->dropColumn('tanggal');
        });
    }
};
