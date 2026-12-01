<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\User;
use App\Support\Topics;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

/**
 * Nhập hàng loạt giấy tờ từ CSV / Excel (.xlsx). Dòng 1 = tiêu đề cột:
 *   ten, loai, co_quan_cap, so, ngay_cap, ngay_het_han, moc_nhac, nguoi_phu_trach_email, ghi_chu, topic
 * Ngày: YYYY-MM-DD hoặc DD/MM/YYYY. moc_nhac: "90;30;7" (trống = mặc định). Dòng lỗi bỏ qua, báo số dòng.
 */
class DocumentImporter
{
    public const COLUMNS = ['ten', 'loai', 'co_quan_cap', 'so', 'ngay_cap', 'ngay_het_han', 'moc_nhac', 'nguoi_phu_trach_email', 'ghi_chu', 'topic'];

    /** @return array{created: int, errors: list<string>} */
    public function import(string $path, ?string $extension = null): array
    {
        $ext = strtolower($extension ?? pathinfo($path, PATHINFO_EXTENSION));
        $rows = $this->readRows($path, $ext);
        $created = 0;
        $errors = [];
        $header = null;

        DB::transaction(function () use ($rows, &$created, &$errors, &$header): void {
            foreach ($rows as $i => $cells) {
                $line = $i + 1;
                if ($header === null) {
                    $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $cells);
                    if (! in_array('ten', $header, true)) {
                        $errors[] = 'Dòng 1: thiếu cột "ten" (xem mẫu cột).';

                        return;
                    }

                    continue;
                }
                if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                    continue;
                }
                $row = [];
                foreach ($header as $idx => $key) {
                    $row[$key] = $cells[$idx] ?? null;
                }
                $result = $this->buildDocument($row);
                if (is_string($result)) {
                    $errors[] = "Dòng {$line}: {$result}";

                    continue;
                }
                Document::create($result);
                $created++;
            }
        });

        return ['created' => $created, 'errors' => $errors];
    }

    /** @return array<string, mixed>|string dữ liệu hợp lệ hoặc thông báo lỗi */
    private function buildDocument(array $row): array|string
    {
        $type = DocumentType::fromInput($row['loai'] ?? null) ?? DocumentType::Khac;
        $issued = $this->date($row['ngay_cap'] ?? null);
        $expires = $this->date($row['ngay_het_han'] ?? null);
        if ($issued === false || $expires === false) {
            return 'ngày sai dạng (YYYY-MM-DD hoặc DD/MM/YYYY)';
        }
        $remind = trim((string) ($row['moc_nhac'] ?? ''));
        $remindDays = $remind === '' ? Document::DEFAULT_REMIND_DAYS
            : array_values(array_map('intval', array_filter(preg_split('/[;,\s]+/', $remind), 'strlen')));

        $ownerId = null;
        if ($email = trim((string) ($row['nguoi_phu_trach_email'] ?? ''))) {
            $ownerId = User::where('email', mb_strtolower($email))->value('id');
            if (! $ownerId) {
                return "không thấy người phụ trách {$email}";
            }
        }

        $data = [
            'name' => trim((string) ($row['ten'] ?? '')),
            'type' => $type->value,
            'issuer' => trim((string) ($row['co_quan_cap'] ?? '')) ?: null,
            'number' => trim((string) ($row['so'] ?? '')) ?: null,
            'issued_on' => $issued,
            'expires_on' => $expires,
            'remind_days' => $remindDays,
            'owner_id' => $ownerId,
            'notes' => trim((string) ($row['ghi_chu'] ?? '')) ?: null,
            'topic' => trim((string) ($row['topic'] ?? '')) ?: 'clinic-admin/legal-and-compliance',
        ];

        $v = Validator::make($data, [
            'name' => ['required', 'max:255'],
            'remind_days' => ['array', 'max:10'],
            'remind_days.*' => ['integer', 'min:0', 'max:3650'],
            'topic' => [Topics::rule()],
        ]);

        return $v->fails() ? implode('; ', $v->errors()->all()) : $data;
    }

    private function date(mixed $value): string|null|false
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y', 'j/n/Y'] as $fmt) {
            try {
                $d = Carbon::createFromFormat('!'.$fmt, $v);
                if ($d && $d->format($fmt) === $v) {
                    return $d->toDateString();
                }
            } catch (Throwable) {
            }
        }

        return false;
    }

    /** @return list<list<mixed>> */
    private function readRows(string $path, string $ext): array
    {
        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            throw new \InvalidArgumentException('Chỉ nhận .csv hoặc .xlsx');
        }
        if ($ext === 'xlsx') {
            $reader = new XlsxReader;
        } else {
            // Excel bản tiếng Việt hay lưu CSV bằng dấu ; → đoán theo dòng đầu
            $first = (string) strtok((string) file_get_contents($path, length: 4096), "\n");
            $opts = new CsvOptions;
            $opts->FIELD_DELIMITER = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $reader = new CsvReader($opts);
        }
        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break; // chỉ sheet đầu
        }
        $reader->close();

        return $rows;
    }
}
