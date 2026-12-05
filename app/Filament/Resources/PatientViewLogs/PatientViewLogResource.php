<?php

namespace App\Filament\Resources\PatientViewLogs;

use App\Filament\Resources\PatientViewLogs\Pages\ListPatientViewLogs;
use App\Models\PatientViewLog;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Nhật ký xem dữ liệu bệnh nhân (ADR-002) – CHỈ CHỦ xem; không ai tạo/sửa/xoá từ UI (DB cũng chặn bằng trigger). */
class PatientViewLogResource extends Resource
{
    protected static ?string $model = PatientViewLog::class;

    protected static ?string $slug = 'nhat-ky-xem-bn';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'lượt xem';

    protected static ?string $pluralModelLabel = 'Nhật ký xem BN';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-eye';

    protected static string|\UnitEnum|null $navigationGroup = 'Quản trị (Chủ)';

    protected static ?int $navigationSort = 25;

    public static function canViewAny(): bool
    {
        return (bool) Auth::user()?->isOwner();
    }

    public static function canView(Model $record): bool
    {
        return false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Lúc')->dateTime('d/m/Y H:i:s', 'Asia/Ho_Chi_Minh')->sortable(),
                TextColumn::make('user_email')->label('Người xem')
                    ->formatStateUsing(fn (PatientViewLog $record) => ($record->user?->name ?? '?').' ('.$record->user_email.')'),
                TextColumn::make('source')->label('Dữ liệu')->badge(),
                TextColumn::make('filters')->label('Bộ lọc')
                    ->state(fn (PatientViewLog $record) => json_encode($record->filters, JSON_UNESCAPED_UNICODE)),
                TextColumn::make('row_count')->label('Số dòng'),
                TextColumn::make('ip_address')->label('IP'),
            ])
            ->filters([
                SelectFilter::make('user_id')->label('Người xem')
                    ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('source')->label('Dữ liệu')->options(['portal.lich_hen' => 'portal.lich_hen']),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListPatientViewLogs::route('/')];
    }
}
