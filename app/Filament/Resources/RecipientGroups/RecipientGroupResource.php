<?php

namespace App\Filament\Resources\RecipientGroups;

use App\Filament\Resources\RecipientGroups\Pages\ManageRecipientGroups;
use App\Models\RecipientGroup;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Nhóm nhận tin ↔ space Google Chat (lễ tân, bác sĩ, phụ tá…). */
class RecipientGroupResource extends Resource
{
    protected static ?string $model = RecipientGroup::class;

    protected static ?string $slug = 'recipient-groups';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'nhóm nhận tin';

    protected static ?string $pluralModelLabel = 'Nhóm nhận tin';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'Tin nhắn';

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Tên nhóm')->required()->maxLength(255),
            TextInput::make('slug')->label('Mã')->required()->regex('/^[a-z0-9-]+$/')->unique(ignoreRecord: true)->maxLength(50),
            TextInput::make('chat_space')->label('Space Google Chat')->placeholder('spaces/AAAA…')->maxLength(100),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('recipients'))
            ->columns([
                TextColumn::make('name')->label('Nhóm')->weight('medium'),
                TextColumn::make('slug')->label('Mã')->color('gray'),
                TextColumn::make('chat_space')->label('Space')->placeholder('—'),
                TextColumn::make('recipients_count')->label('Số người'),
            ])
            ->recordActions([EditAction::make()->iconButton()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRecipientGroups::route('/')];
    }
}
