<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Phân quyền – CHỈ CHỦ tick quyền module cho từng vai trò (Thư ký mở dần). Vai trò cố định, không tạo/xoá.
 * Phần chỉ Chủ (tài khoản, phân quyền, lương người khác, hồ sơ nhân sự) không nằm trong danh sách tick.
 */
class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $slug = 'roles';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'vai trò';

    protected static ?string $pluralModelLabel = 'Phân quyền';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Quản trị (Chủ)';

    protected static ?int $navigationSort = 21;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return $record->name !== Roles::CHU && parent::canEdit($record);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            CheckboxList::make('permissions')->label('Quyền module')
                ->options(Roles::MODULE_PERMISSIONS)
                ->afterStateHydrated(fn (CheckboxList $c, ?Role $record) => $c->state($record?->permissions->pluck('name')->all() ?? []))
                ->dehydrated(false)
                ->saveRelationshipsUsing(function (Role $record, $state): void {
                    $record->syncPermissions(array_values(array_intersect((array) $state, array_keys(Roles::MODULE_PERMISSIONS))));
                    app(PermissionRegistrar::class)->forgetCachedPermissions();
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('permissions')->withCount('users'))
            ->columns([
                TextColumn::make('name')->label('Vai trò')->weight('medium')
                    ->formatStateUsing(fn (string $state) => Roles::LABELS[$state] ?? $state),
                TextColumn::make('permissions.name')->label('Quyền')->badge()
                    ->formatStateUsing(fn (string $state) => Roles::MODULE_PERMISSIONS[$state] ?? $state)
                    ->placeholder(fn (Role $r) => $r->name === Roles::CHU ? 'Toàn quyền' : 'Chỉ việc của mình'),
                TextColumn::make('users_count')->label('Số người'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRoles::route('/')];
    }
}
