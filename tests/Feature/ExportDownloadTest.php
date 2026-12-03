<?php

namespace Tests\Feature;

use App\Models\Export;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExportDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_ekspor_menyimpan_berkas_dan_unduh_riwayat(): void
    {
        $u = Pengguna::factory()->create();

        $r = $this->actingAs($u)->get('/panel/laporan/ekspor/buku-kas?format=xlsx&periode=12');
        $this->assertEquals(200, $r->getStatusCode(), 'ekspor status='.$r->getStatusCode());

        $record = Export::orderByDesc('id')->first();
        $this->assertNotNull($record, 'riwayat ekspor tidak tercatat');
        $rel = 'filament_exports/'.$record->file_name;
        $absolute = Storage::disk('local')->path($rel);
        $this->assertTrue(Storage::disk('local')->exists($rel), 'storage exists='.$rel);
        $this->assertFileExists($absolute, 'file exists at '.$absolute);
        $this->assertNotNull($record->completed_at);

        $dl = $this->actingAs($u)->get("/admin/ekspor-unduhan/{$record->id}/unduh");
        $this->assertEquals(200, $dl->getStatusCode(), 'unduh riwayat status='.$dl->getStatusCode());

        @unlink(storage_path('app/'.$rel));
    }
}
