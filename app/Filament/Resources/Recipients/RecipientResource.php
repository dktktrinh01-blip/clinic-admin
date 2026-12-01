<?php

namespace App\Filament\Resources\Recipients;

use App\Filament\Resources\Recipients\Pages\ManageRecipients;
use App\Models\Recipient;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Người nhận tin Google Chat (pha 1, mục 5). */
class RecipientResource extends Resource
{
    protected static ?string $model = Recipient::class;

    protected static ?string $slug = 'recipients';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'người nhận tin';

    protected static ?string $pluralModelLabel = 'Người nhận tin';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|\UnitEnum|null $navigationGroup = 'Tin nhắn';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('user_id')->label('Nhân viên (tài khoản app)')->relationship('user', 'name')->searchable()->preload()
                ->unique(ignoreRecord: true),
            TextInput::make('name')->label('Tên hiển thị')->required()->maxLength(255),
            TextInput::make('chat_email')->label('Email Google Chat (cá nhân)')->email()->required()->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn ($s) => mb_strtolower(trim((string) $s))),
            Select::make('groups')->label('Nhóm')->relationship('groups', 'name')->multiple()->preload(),
            Toggle::make('is_active')->label('Đang nhận tin')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Tên')->searchable()->weight('medium'),
                TextColumn::make('chat_email')->label('Email Chat')->searchable(),
                TextColumn::make('groups.name')->label('Nhóm')->badge(),
                IconColumn::make('is_active')->label('Nhận tin')->boolean(),
            ])
            ->recordActions([EditAction::make()->iconButton(), DeleteAction::make()->iconButton()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRecipients::route('/')];
    }
}
