<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Services\DocumentImporter;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_nhap_csv_mau_va_bao_dong_loi(): void
    {
        $chu = $this->userWithRole(Roles::CHU, ['email' => 'chu@dev.local']);
        $csv = tempnam(sys_get_temp_dir(), 'gt').'.csv';
        file_put_contents($csv, file_get_contents(public_path('samples/giay-to-mau.csv'))
            ."Sai ngày,khac,,,,31-12-2026,,,,\n"
            ."PCCC,pccc,Công an,,,2027-06-30,60;15,chu@dev.local,,\n");

        $r = app(DocumentImporter::class)->import($csv);
        unlink($csv);

        $this->assertSame(3, $r['created']);
        $this->assertCount(1, $r['errors']);
        $this->assertStringContainsString('Dòng 4', $r['errors'][0]);

        $x = Document::where('name', 'Kiểm định máy X-quang')->sole();
        $this->assertSame('kiem_dinh_thiet_bi', $x->type->value);
        $this->assertSame('2027-03-15', $x->expires_on->toDateString());
        $this->assertSame([90, 30, 7], $x->remind_days);
        $p = Document::where('name', 'PCCC')->sole();
        $this->assertSame([60, 15], $p->remind_days);
        $this->assertSame($chu->id, $p->owner_id);
    }

    public function test_csv_dau_cham_phay(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'gt').'.csv';
        file_put_contents($csv, "\xEF\xBB\xBFten;loai;ngay_het_han\nHợp đồng thuê nhà;hop_dong;01/02/2028\n");
        $r = app(DocumentImporter::class)->import($csv);
        unlink($csv);
        $this->assertSame(1, $r['created'], implode(';', $r['errors']));
        $this->assertSame('2028-02-01', Document::sole()->expires_on->toDateString());
    }
}
