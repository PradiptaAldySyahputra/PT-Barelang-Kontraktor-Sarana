<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AkunKas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * SALDO AWAL / PENYESUAIAN KAS & BANK.
 *
 * Walan tabel infrastruktur (bukan domain) untuk menyetel nominal dasar per
 * akun (kas/bank) — dipakai saat aplikasi baru mulai (saldo awal real) atau
 * untuk merekonsiliasi selisih saldo aplikasi vs saldo real.
 *
 * Rumus saldo (SaldoKas) = nominal saldo awal + Σ uang masuk − Σ uang keluar.
 */
final class SaldoAwal extends Model
{
    protected $table = 'saldo_awal';

    protected $fillable = [
        'akun',
        'nominal',
        'tanggal',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
        ];
    }

    public static function nominal(string|AkunKas $akun): float
    {
        $nilai = $akun instanceof AkunKas ? $akun->value : $akun;

        return (float) self::query()->where('akun', $nilai)->value('nominal') ?? 0.0;
    }

    /**
     * Tanggal acuan saldo awal: transaksi pada/tanggal ini dianggap sudah
     * termasuk dalam saldo awal (tidak dihitung ulang). Null = semua transaksi
     * ikut dihitung (perilaku lama).
     */
    public static function tanggalAcuan(string|AkunKas $akun): ?string
    {
        $nilai = $akun instanceof AkunKas ? $akun->value : $akun;

        $tanggal = self::query()->where('akun', $nilai)->value('tanggal');

        return $tanggal ? Carbon::parse($tanggal)->toDateString() : null;
    }
}
