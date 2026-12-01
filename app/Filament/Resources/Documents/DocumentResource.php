<?php

namespace App\Filament\Resources\Documents;

use App\Enums\DocumentType;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\Documents\Pages\EditDocument;
use App\Filament\Resources\Documents\Pages\ListDocuments;
use App\Models\Document;
use App\Support\Topics;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Giấy tờ & hạn (pha 1, mục 3). Quyền: documents.view / documents.manage (Chủ luôn có). */
class DocumentResource extends Resource
{
    protected static ?string $model = Document::class;

    protected static ?string $slug = 'documents';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $modelLabel = 'giấy tờ';

    protected static ?string $pluralModelLabel = 'Giấy tờ & hạn';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Grid::make(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')->label('Tên giấy tờ')->required()->maxLength(255)->columnSpanFull(),
                Select::make('type')->label('Loại')->options(DocumentType::class)->required()->default(DocumentType::GiayPhepHoatDong),
                TextInput::make('issuer')->label('Cơ quan cấp')->maxLength(255),
                TextInput::make('number')->label('Số giấy tờ')->maxLength(100),
                Select::make('owner_id')->label('Người phụ trách')->relationship('owner', 'name', fn (Builder $query) => $query->where('is_active', true))
                    ->searchable()->preload(),
                DatePicker::make('issued_on')->label('Ngày cấp')->native(false)->displayFormat('d/m/Y'),
                DatePicker::make('expires_on')->label('Ngày hết hạn')->native(false)->displayFormat('d/m/Y')
                    ->helperText('Để trống nếu không hết hạn.'),
                TagsInput::make('remind_days')->label('Mốc nhắc (số ngày trước hạn)')->default(['90', '30', '7'])
                    ->nestedRecursiveRules(['integer', 'min:0', 'max:3650'])
                    ->dehydrateStateUsing(fn ($state) => collect($state ?: Document::DEFAULT_REMIND_DAYS)->map(fn ($d) => (int) $d)->unique()->sortDesc()->values()->all()),
                Select::make('topic')->label('Topic')->options(Topics::ALL)->required()->default('clinic-admin/legal-and-compliance'),
                FileUpload::make('scan_path')->label('File scan')->disk('scans')->directory('documents')->visibility('private')
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])->maxSize(20 * 1024)
                    ->downloadable()->columnSpanFull(),
                Textarea::make('notes')->label('Ghi chú')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('owner'))
            ->columns([
                TextColumn::make('name')->label('Tên')->searchable()->weight('medium')->wrap()
                    ->description(fn (Document $r) => $r->type?->getLabel().($r->issuer ? ' · '.$r->issuer : '')),
                TextColumn::make('expires_on')->label('Hết hạn')->date('d/m/Y')->sortable()->placeholder('Không hạn')
                    ->description(fn (Document $r) => $r->daysLeft() === null ? null
                        : ($r->daysLeft() < 0 ? 'Quá hạn '.abs($r->daysLeft()).' ngày' : 'Còn '.$r->daysLeft().' ngày'))
                    ->color(fn (Document $r) => match (true) {
                        $r->daysLeft() === null => null,
                        $r->daysLeft() < 0 => 'danger',
                        $r->daysLeft() <= 30 => 'warning',
                        default => null,
                    }),
                TextColumn::make('owner.name')->label('Phụ trách')->placeholder('—')->toggleable(),
                TextColumn::make('topic')->label('Topic')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('expires_on')
            ->filters([
                SelectFilter::make('type')->label('Loại')->options(DocumentType::class),
                Filter::make('sap_het_han')->label('Hết hạn trong 90 ngày')
                    ->query(fn (Builder $query) => $query->whereNotNull('expires_on')->whereDate('expires_on', '<=', today()->addDays(90))),
            ])
            ->recordActions([
                Action::make('scan')->label('Scan')->icon(Heroicon::OutlinedPaperClip)->iconButton()
                    ->visible(fn (Document $r) => filled($r->scan_path))
                    ->url(fn (Document $r) => route('documents.scan', $r), shouldOpenInNewTab: true),
                EditAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDocuments::route('/'),
            'create' => CreateDocument::route('/create'),
            'edit' => EditDocument::route('/{record}/edit'),
        ];
    }
}
