<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Filament\Resources\Products\RelationManagers\ImagesRelationManager;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|UnitEnum|null $navigationGroup = 'Sản phẩm';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Sản phẩm';

    protected static ?string $pluralModelLabel = 'Sản phẩm';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin cơ bản')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Tên sản phẩm')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
                        TextInput::make('slug')
                            ->label('Đường dẫn (slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('sku')
                            ->label('Mã SKU')
                            ->maxLength(255),
                        Select::make('category_id')
                            ->label('Danh mục')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('brand_id')
                            ->label('Thương hiệu')
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Select::make('supplier_id')
                            ->label('Nhà cung cấp')
                            ->relationship('supplier', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        Select::make('gender')
                            ->label('Giới tính')
                            ->options(Product::GENDERS)
                            ->default('unisex'),
                        Select::make('age_group')
                            ->label('Nhóm tuổi')
                            ->options(Product::AGE_GROUPS),
                    ]),
                Section::make('Giá & mô tả')
                    ->columns(2)
                    ->schema([
                        TextInput::make('price')
                            ->label('Giá bán (₫)')
                            ->numeric()
                            ->required()
                            ->minValue(0),
                        TextInput::make('sale_price')
                            ->label('Giá khuyến mãi (₫)')
                            ->numeric()
                            ->minValue(0)
                            ->nullable(),
                        Textarea::make('short_description')
                            ->label('Mô tả ngắn')
                            ->rows(2)
                            ->columnSpanFull(),
                        RichEditor::make('description')
                            ->label('Mô tả chi tiết')
                            ->columnSpanFull(),
                    ]),
                Section::make('Ảnh sản phẩm')
                    ->schema([
                        FileUpload::make('cover_image')
                            ->label('Ảnh đại diện')
                            ->image()
                            ->directory('products'),
                    ]),
                Section::make('Trạng thái')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Đang bán')
                            ->default(true),
                        Toggle::make('is_featured')
                            ->label('Sản phẩm nổi bật')
                            ->default(false),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')->label('Tên sản phẩm'),
                TextEntry::make('sku')->label('SKU'),
                TextEntry::make('category.name')->label('Danh mục'),
                TextEntry::make('brand.name')->label('Thương hiệu')->placeholder('—'),
                TextEntry::make('price')->label('Giá bán')->money('VND'),
                TextEntry::make('sale_price')->label('Giá khuyến mãi')->money('VND')->placeholder('—'),
                TextEntry::make('gender')->label('Giới tính')
                    ->formatStateUsing(fn (?string $state): string => Product::GENDERS[$state] ?? (string) $state),
                TextEntry::make('age_group')->label('Nhóm tuổi')
                    ->formatStateUsing(fn (?string $state): string => Product::AGE_GROUPS[$state] ?? (string) $state),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                ImageColumn::make('cover_image')
                    ->label('Ảnh')
                    ->height(50),
                TextColumn::make('name')
                    ->label('Tên sản phẩm')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('price')
                    ->label('Giá')
                    ->money('VND')
                    ->sortable(),
                TextColumn::make('variants_sum_stock')
                    ->label('Tồn kho')
                    ->sum('variants', 'stock')
                    ->badge()
                    ->color(fn ($state): string => (int) $state <= 5 ? 'danger' : 'success')
                    ->formatStateUsing(fn ($state): string => (string) ((int) $state)),
                IconColumn::make('is_active')
                    ->label('Đang bán')
                    ->boolean(),
                IconColumn::make('is_featured')
                    ->label('Nổi bật')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Danh mục')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('brand_id')
                    ->label('Thương hiệu')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('gender')
                    ->label('Giới tính')
                    ->options(Product::GENDERS),
                TernaryFilter::make('is_active')
                    ->label('Đang bán'),
                TernaryFilter::make('is_featured')
                    ->label('Nổi bật'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ImagesRelationManager::class,
            VariantsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'view' => ViewProduct::route('/{record}'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
