<?php

namespace App\Filament\Widgets;

use App\Models\Document;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;

/** Trang chủ: giấy tờ hết hạn trong 90 ngày (người có quyền xem giấy tờ). */
class ExpiringDocuments extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Giấy tờ sắp hết hạn (90 ngày)';

    public static function canView(): bool
    {
        return Auth::user()?->can('viewAny', Document::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Document::query()->whereNotNull('expires_on')->whereDate('expires_on', '<=', today()->addDays(90)))
            ->defaultSort('expires_on')
            ->paginated([10])
            ->columns([
                TextColumn::make('name')->label('Giấy tờ')->wrap(),
                TextColumn::make('expires_on')->label('Hết hạn')->date('d/m/Y')
                    ->description(fn (Document $r) => $r->daysLeft() < 0 ? 'Quá hạn' : 'Còn '.$r->daysLeft().' ngày')
                    ->color(fn (Document $r) => $r->daysLeft() <= 30 ? 'danger' : 'warning'),
            ])
            ->emptyStateHeading('Không có giấy tờ sắp hết hạn');
    }
}
