<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BundelTest extends TestCase
{
    use RefreshDatabase;

    public function test_bundel_berisi_7_berkas(): void
    {
        $u = Pengguna::factory()->create();
        $this->actingAs($u);

        $respons = $this->get('/panel/laporan/bundel-zip?periode=12');
        $this->assertEquals(200, $respons->getStatusCode());

        // Zip harus berisi 7 berkas xlsx.
        $temp = tempnam(sys_get_temp_dir(), 'bundle');
        file_put_contents($temp, $respons->baseResponse->getFile()->getContent());
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($temp) === true, 'gagal buka zip');
        $this->assertSame(7, $zip->numFiles, 'jumlah berkas dalam zip');
        $zip->close();
        @unlink($temp);
    }
}
