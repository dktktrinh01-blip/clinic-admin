<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\TaskResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewTask extends ViewRecord
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            TaskResource::statusAction('ack', 'Đã xem', Heroicon::OutlinedEye, fn ($r) => $r->status === TaskStatus::Moi),
            TaskResource::statusAction('dang_lam', 'Đang làm', Heroicon::OutlinedPlay,
                fn ($r) => in_array($r->status, [TaskStatus::Moi, TaskStatus::DaXem], true)),
            TaskResource::statusAction('done', 'Xong', Heroicon::OutlinedCheckCircle, fn ($r) => $r->status->isOpen()),
            EditAction::make(),
        ];
    }
}
