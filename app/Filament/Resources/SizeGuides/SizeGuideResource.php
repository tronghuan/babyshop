<?php

namespace App\Filament\Resources\SizeGuides;

use App\Filament\Resources\SizeGuides\Pages\CreateSizeGuide;
use App\Filament\Resources\SizeGuides\Pages\EditSizeGuide;
use App\Filament\Resources\SizeGuides\Pages\ListSizeGuides;
use App\Models\Product;
use App\Models\SizeGuide;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class SizeGuideResource extends Resource
{
    protected static ?string $model = SizeGuide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'Hướng dẫn chọn size';

    protected static ?string $pluralModelLabel = 'Hướng dẫn chọn size';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Tiêu đề')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')
                    ->label('Đường dẫn (slug)')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('gender')
                    ->label('Giới tính')
                    ->options(Product::GENDERS)
                    ->default('unisex')
                    ->required(),
                Select::make('category_id')
                    ->label('Danh mục áp dụng (tùy chọn)')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                Textarea::make('description')
                    ->label('Mô tả')
                    ->rows(2)
                    ->columnSpanFull(),
                Repeater::make('rows')
                    ->label('Bảng size')
                    ->schema([
                        TextInput::make('size')->label('Size')->required(),
                        TextInput::make('age')->label('Độ tuổi'),
                        TextInput::make('height')->label('Chiều cao'),
                        TextInput::make('weight')->label('Cân nặng'),
                    ])
                    ->columns(4)
                    ->columnSpanFull()
                    ->addActionLabel('Thêm dòng')
                    ->reorderable(),
                TextInput::make('sort_order')
                    ->label('Thứ tự')
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('Kích hoạt')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Tiêu đề')->searchable()->sortable(),
                TextColumn::make('gender')
                    ->label('Giới tính')
                    ->formatStateUsing(fn (string $state) => Product::GENDERS[$state] ?? $state)
                    ->badge(),
                TextColumn::make('category.name')->label('Danh mục')->toggleable(),
                TextColumn::make('sort_order')->label('Thứ tự')->sortable(),
                IconColumn::make('is_active')->label('Kích hoạt')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSizeGuides::route('/'),
            'create' => CreateSizeGuide::route('/create'),
            'edit' => EditSizeGuide::route('/{record}/edit'),
        ];
    }
}
