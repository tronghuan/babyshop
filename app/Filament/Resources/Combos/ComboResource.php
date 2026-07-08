<?php

namespace App\Filament\Resources\Combos;

use App\Filament\Resources\Combos\Pages\CreateCombo;
use App\Filament\Resources\Combos\Pages\EditCombo;
use App\Filament\Resources\Combos\Pages\ListCombos;
use App\Models\Combo;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ComboResource extends Resource
{
    protected static ?string $model = Combo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static string|UnitEnum|null $navigationGroup = 'Khuyến mãi';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Combo';

    protected static ?string $pluralModelLabel = 'Combo';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên combo')->required()->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')->label('Slug')->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('combo_price')->label('Giá combo')->numeric()->required(),
            FileUpload::make('image')->label('Ảnh')->image()->directory('combos'),
            Textarea::make('description')->label('Mô tả')->rows(2)->columnSpanFull(),
            DateTimePicker::make('starts_at')->label('Bắt đầu'),
            DateTimePicker::make('ends_at')->label('Kết thúc'),
            Toggle::make('is_active')->label('Kích hoạt')->default(true),
            Repeater::make('items')->label('Sản phẩm trong combo')
                ->relationship()
                ->schema([
                    Select::make('product_id')->label('Sản phẩm')
                        ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()->required(),
                    TextInput::make('quantity')->label('Số lượng')->numeric()->default(1)->required(),
                ])
                ->columns(2)
                ->columnSpanFull()
                ->addActionLabel('Thêm sản phẩm'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('image')->label('Ảnh')->height(40),
            TextColumn::make('name')->label('Tên')->searchable(),
            TextColumn::make('combo_price')->label('Giá combo')->numeric()->sortable(),
            TextColumn::make('items_count')->label('Số SP')->counts('items')->badge(),
            IconColumn::make('is_active')->label('Kích hoạt')->boolean(),
        ])
        ->recordActions([EditAction::make()])
        ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCombos::route('/'),
            'create' => CreateCombo::route('/create'),
            'edit' => EditCombo::route('/{record}/edit'),
        ];
    }
}
