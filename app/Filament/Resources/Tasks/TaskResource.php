<?php

namespace App\Filament\Resources\Tasks;

use App\Enums\Recurrence;
use App\Enums\TaskKind;
use App\Enums\TaskStatus;
use App\Enums\Urgency;
use App\Filament\Resources\Tasks\Pages\CreateTask;
use App\Filament\Resources\Tasks\Pages\EditTask;
use App\Filament\Resources\Tasks\Pages\ListTasks;
use App\Filament\Resources\Tasks\Pages\ViewTask;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskWorkflow;
use App\Support\Topics;
use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/** Việc (pha 1, mục 4). Người không có quyền tasks.view_all chỉ thấy việc giao cho mình / do mình giao. */
class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static ?string $slug = 'tasks';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'việc';

    protected static ?string $pluralModelLabel = 'Việc';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(Auth::user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Grid::make(['default' => 1, 'md' => 2])->schema([
                TextInput::make('title')->label('Tiêu đề')->required()->maxLength(255)->columnSpanFull(),
                Textarea::make('description')->label('Mô tả')->rows(3)->columnSpanFull(),
                Select::make('assignees')->label('Người nhận')->multiple()->required()->preload()->searchable()
                    ->relationship('assignees', 'name', fn (Builder $query) => $query->where('is_active', true)->orderBy('name'))
                    ->getOptionLabelFromRecordUsing(fn (User $u) => $u->name.' – '.$u->roleLabel()),
                DateTimePicker::make('due_at')->label('Hạn')->seconds(false)->native(false),
                Select::make('topic')->label('Topic')->options(Topics::ALL)->required()->default('clinic-admin/clinical-operations'),
                Select::make('urgency')->label('Mức khẩn')->options(Urgency::class)->required()->default(Urgency::Thuong),
                Select::make('kind')->label('Loại')->options(TaskKind::class)->required()->default(TaskKind::DotXuat)->live(),
                Select::make('recurrence')->label('Nhịp lặp')->options(Recurrence::class)
                    ->visible(fn (Get $get) => self::isRecurring($get('kind')))
                    ->required(fn (Get $get) => self::isRecurring($get('kind'))),
            ]),
        ]);
    }

    private static function isRecurring(mixed $kind): bool
    {
        return ($kind instanceof TaskKind ? $kind : TaskKind::tryFrom((string) $kind)) === TaskKind::DinhKy;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                TextEntry::make('code')->label('Mã')->state(fn (Task $r) => $r->code()),
                TextEntry::make('status')->label('Trạng thái')->badge(),
                TextEntry::make('title')->label('Tiêu đề')->columnSpanFull(),
                TextEntry::make('description')->label('Mô tả')->placeholder('—')->columnSpanFull(),
                TextEntry::make('assignees.name')->label('Người nhận')->badge(),
                TextEntry::make('assigner.name')->label('Người giao')->placeholder('—'),
                TextEntry::make('due_at')->label('Hạn')->dateTime('d/m/Y H:i')->placeholder('—'),
                TextEntry::make('urgency')->label('Mức khẩn')->badge(),
                TextEntry::make('kind')->label('Loại'),
                TextEntry::make('recurrence')->label('Nhịp lặp')->placeholder('—'),
                TextEntry::make('topic')->label('Topic'),
                TextEntry::make('snoozed_until')->label('Hoãn nhắc tới')->dateTime('d/m/Y H:i')->placeholder('—'),
            ]),
            Section::make('Nhật ký')->schema([
                RepeatableEntry::make('logs')->hiddenLabel()->schema([
                    TextEntry::make('created_at')->hiddenLabel()->dateTime('d/m/Y H:i'),
                    TextEntry::make('action')->hiddenLabel()->badge(),
                    TextEntry::make('summary')->hiddenLabel()->state(fn ($record) => trim(
                        ($record->user?->name ?? $record->via).' '
                        .($record->to_status ? '→ '.TaskStatus::from($record->to_status)->getLabel() : '')
                        .($record->note ? ' · '.$record->note : '')
                    )),
                ])->columns(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['assignees', 'assigner']))
            ->columns([
                TextColumn::make('id')->label('Mã')->formatStateUsing(fn ($state, Task $r) => $r->code())->sortable(),
                TextColumn::make('title')->label('Tiêu đề')->searchable()->weight('medium')->wrap()
                    ->description(fn (Task $r) => $r->assignees->pluck('name')->join(', ')),
                TextColumn::make('due_at')->label('Hạn')->dateTime('d/m H:i')->sortable()
                    ->color(fn (Task $r) => $r->due_at?->isPast() && $r->status->isOpen() ? 'danger' : null),
                TextColumn::make('urgency')->label('Khẩn')->badge()->toggleable(),
                TextColumn::make('status')->label('Trạng thái')->badge(),
            ])
            ->defaultSort('due_at')
            ->filters([
                SelectFilter::make('status')->label('Trạng thái')->options(TaskStatus::class)->multiple()
                    ->default(TaskStatus::openValues()),
                Filter::make('mine')->label('Chỉ việc của tôi')
                    ->query(fn (Builder $query) => $query->whereHas('assignees', fn (Builder $a) => $a->whereKey(Auth::id()))),
            ])
            ->recordActions([
                self::statusAction('ack', 'Đã xem', Heroicon::OutlinedEye, fn (Task $r) => $r->status === TaskStatus::Moi),
                self::statusAction('dang_lam', 'Đang làm', Heroicon::OutlinedPlay,
                    fn (Task $r) => in_array($r->status, [TaskStatus::Moi, TaskStatus::DaXem], true)),
                self::statusAction('done', 'Xong', Heroicon::OutlinedCheckCircle, fn (Task $r) => $r->status->isOpen()),
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
            ]);
    }

    /** Nút đổi trạng thái (người nhận hoặc người quản lý việc) – qua TaskWorkflow để luôn ghi nhật ký. */
    public static function statusAction(string $name, string $label, Heroicon $icon, \Closure $visible): Action
    {
        return Action::make($name)->label($label)->icon($icon)->button()->size('sm')
            ->color($name === 'done' ? 'success' : 'gray')
            ->visible(fn (Task $record) => $visible($record) && Auth::user()->can('changeStatus', $record))
            ->action(function (Task $record) use ($name): void {
                $flow = app(TaskWorkflow::class);
                try {
                    match ($name) {
                        'ack' => $flow->ack($record, Auth::user()),
                        'dang_lam' => $flow->setStatus($record, TaskStatus::DangLam, Auth::user()),
                        'done' => $flow->done($record, Auth::user()),
                        'huy' => $flow->setStatus($record, TaskStatus::Huy, Auth::user()),
                    };
                    Notification::make()->title($record->code().': '.$record->status->getLabel())->success()->send();
                } catch (DomainException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTasks::route('/'),
            'create' => CreateTask::route('/create'),
            'view' => ViewTask::route('/{record}'),
            'edit' => EditTask::route('/{record}/edit'),
        ];
    }
}
