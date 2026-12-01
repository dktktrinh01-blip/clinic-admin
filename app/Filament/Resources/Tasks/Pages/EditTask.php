<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Resources\Tasks\TaskResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditTask extends EditRecord
{
    protected static string $resource = TaskResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['kind'] ?? null) !== 'dinh_ky') {
            $data['recurrence'] = null;
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            TaskResource::statusAction('huy', 'Huỷ việc', Heroicon::OutlinedXCircle, fn ($r) => $r->status->isOpen())
                ->color('danger')->requiresConfirmation(),
        ];
    }
}
