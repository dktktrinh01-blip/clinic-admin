<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Models\Document;
use App\Services\DocumentImporter;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ListDocuments extends ListRecords
{
    protected static string $resource = DocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Thêm giấy tờ'),
            Action::make('import')->label('Nhập CSV / Excel')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                ->visible(fn () => Auth::user()->can('create', Document::class))
                ->modalDescription('Dòng 1 = tên cột: '.implode(', ', DocumentImporter::COLUMNS)
                    .'. Ngày: YYYY-MM-DD hoặc DD/MM/YYYY. moc_nhac: 90;30;7. Mẫu: /samples/giay-to-mau.csv')
                ->schema([
                    FileUpload::make('file')->label('File .csv / .xlsx')->required()->disk('local')->directory('imports')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                        ->storeFileNamesIn('original_name'),
                ])
                ->action(function (array $data): void {
                    $disk = Storage::disk('local');
                    $ext = pathinfo($data['original_name'] ?? $data['file'], PATHINFO_EXTENSION);
                    try {
                        $result = app(DocumentImporter::class)->import($disk->path($data['file']), $ext);
                    } catch (\Throwable $e) {
                        Notification::make()->title('Không đọc được file: '.$e->getMessage())->danger()->send();

                        return;
                    } finally {
                        $disk->delete($data['file']);
                    }
                    Notification::make()->title("Đã nhập {$result['created']} giấy tờ")
                        ->body($result['errors'] ? implode("\n", array_slice($result['errors'], 0, 10)) : null)
                        ->color($result['errors'] ? 'warning' : 'success')->send();
                }),
        ];
    }
}
