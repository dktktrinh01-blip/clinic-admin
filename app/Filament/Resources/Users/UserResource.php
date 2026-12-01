<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Support\Roles;
use BackedEnum;
use Closure;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Tài khoản nhân viên – CHỈ CHỦ (OwnerOnlyPolicy). Không xoá, khoá thay xoá. Mỗi người 1 vai trò. */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'users';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'tài khoản';

    protected static ?string $pluralModelLabel = 'Tài khoản';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Quản trị (Chủ)';

    protected static ?int $navigationSort = 20;

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Họ tên')->required()->maxLength(255),
            TextInput::make('email')->label('Email đăng nhập')->email()->required()->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn ($s) => mb_strtolower(trim((string) $s))),
            TextInput::make('password')->label(fn (?User $record) => $record ? 'Mật khẩu mới (trống = giữ)' : 'Mật khẩu')
                ->password()->revealable()->minLength(8)
                ->required(fn (?User $record) => $record === null)
                ->dehydrated(fn (?string $state) => filled($state))->autocomplete('new-password'),
            Select::make('role')->label('Vai trò')->options(Roles::LABELS)->required()
                ->afterStateHydrated(fn (Select $c, ?User $record) => $c->state($record?->getRoleNames()->first()))
                ->dehydrated(false)
                ->saveRelationshipsUsing(fn (User $record, $state) => $record->syncRoles([$state]))
                ->rule(fn (?User $record) => function (string $attr, $value, Closure $fail) use ($record): void {
                    if ($record?->is(Auth::user()) && $value !== Roles::CHU) {
                        $fail('Không tự bỏ vai trò Chủ của chính mình.');
                    }
                }),
            Toggle::make('is_active')->label('Đang hoạt động')->default(true)
                ->rule(fn (?User $record) => function (string $attr, $value, Closure $fail) use ($record): void {
                    if (! $value && $record?->is(Auth::user())) {
                        $fail('Không tự khoá tài khoản đang đăng nhập.');
                    }
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('roles'))
            ->columns([
                TextColumn::make('name')->label('Họ tên')->searchable()->weight('medium'),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('role')->label('Vai trò')->badge()->state(fn (User $r) => $r->roleLabel()),
                IconColumn::make('is_active')->label('Hoạt động')->boolean(),
            ])
            ->recordActions([EditAction::make()->iconButton()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
