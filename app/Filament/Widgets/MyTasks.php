<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Task;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;

/** Trang chủ: việc đang mở giao cho tôi (điện thoại xem nhanh). */
class MyTasks extends TableWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Việc của tôi';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Task::query()->open()->whereHas('assignees', fn ($query) => $query->whereKey(Auth::id())))
            ->defaultSort('due_at')
            ->paginated([10])
            ->recordUrl(fn (Task $r) => TaskResource::getUrl('view', ['record' => $r]))
            ->columns([
                TextColumn::make('title')->label('Việc')->wrap()->description(fn (Task $r) => $r->code()),
                TextColumn::make('due_at')->label('Hạn')->dateTime('d/m H:i')
                    ->color(fn (Task $r) => $r->due_at?->isPast() ? 'danger' : null),
                TextColumn::make('status')->label('Trạng thái')->badge(),
            ])
            ->emptyStateHeading('Không có việc đang mở');
    }
}
