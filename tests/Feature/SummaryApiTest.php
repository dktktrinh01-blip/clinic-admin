<?php

namespace Tests\Feature;

use App\Models\Summary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** POST summaries: chỉ số gộp từ clinic-manager; không nhận tên / SĐT. */
class SummaryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_nhan_so_gop_va_ghi_de_cung_khoa(): void
    {
        $h = ['Authorization' => 'Bearer '.$this->apiToken('clinic-manager', ['write:summaries'])];
        $body = ['kind' => 'revenue_by_doctor', 'period' => '2026-11', 'items' => [
            ['key' => 'bs-01', 'metrics' => ['revenue' => 15000000, 'visits' => 42]],
        ]];
        $this->postJson('/api/data/v1/summaries', $body, $h)->assertCreated()->assertJsonPath('data.stored', 1);
        $body['items'][0]['metrics']['visits'] = 43;
        $this->postJson('/api/data/v1/summaries', $body, $h)->assertCreated();

        $s = Summary::sole();
        $this->assertSame('clinic-manager', $s->source);
        $this->assertSame(43, $s->metrics['visits']);
    }

    public function test_tu_choi_ten_va_sdt(): void
    {
        $h = ['Authorization' => 'Bearer '.$this->apiToken('clinic-manager', ['write:summaries'])];
        $base = ['kind' => 'revenue_by_doctor', 'period' => '2026-11'];

        $cases = [
            $base + ['items' => [['key' => 'Huỳnh Lê Hải Trình', 'metrics' => ['revenue' => 1]]]],
            $base + ['items' => [['key' => 'bs-01', 'metrics' => ['revenue' => 'Nguyễn Văn A']]]],
            $base + ['items' => [['key' => 'bs-01', 'fullname' => 'Nguyễn Văn A', 'metrics' => ['revenue' => 1]]]],
            $base + ['items' => [['key' => 'bs-01', 'metrics' => ['revenue' => 1, 'phone' => '0901234567x']]]],
            $base + ['phone' => '0901234567', 'items' => [['key' => 'bs-01', 'metrics' => ['revenue' => 1]]]],
            $base + ['items' => [['key' => 'bs-01', 'metrics' => ['Số ĐT' => 901234567]]]],
        ];
        foreach ($cases as $i => $body) {
            $this->postJson('/api/data/v1/summaries', $body, $h)->assertStatus(422);
        }
        $this->assertSame(0, Summary::count());
    }
}
