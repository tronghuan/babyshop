<?php

namespace App\Filament\Resources\FlashSales;

use App\Filament\Resources\FlashSales\Pages\CreateFlashSale;
use App\Filament\Resources\FlashSales\Pages\EditFlashSale;
use App\Filament\Resources\FlashSales\Pages\ListFlashSales;
use App\Models\FlashSale;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FlashSaleResource extends Resource
{
    protected static ?string $model = FlashSale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static string|UnitEnum|null $navigationGroup = 'Khuyến mãi';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Flash sale';

    protected static ?string $pluralModelLabel = 'Flash sale';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên đợt flash sale')->required()->maxLength(255),
            DateTimePicker::make('starts_at')->label('Bắt đầu')->required(),
            DateTimePicker::make('ends_at')->label('Kết thúc')->required(),
            Toggle::make('is_active')->label('Kích hoạt')->default(true),
            Repeater::make('items')->label('Sản phẩm flash sale')
                ->relationship()
                ->schema([
                    Select::make('product_id')->label('Sản phẩm')
                        ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()->required(),
                    TextInput::make('sale_price')->label('Giá flash')->numeric()->required(),
                    TextInput::make('quantity_limit')->label('Giới hạn SL')->numeric(),
                ])
                ->columns(3)
                ->columnSpanFull()
                ->addActionLabel('Thêm sản phẩm'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Tên')->searchable(),
            TextColumn::make('items_count')->label('Số SP')->counts('items')->badge(),
            TextColumn::make('starts_at')->label('Bắt đầu')->dateTime('d/m/Y H:i')->sortable(),
            TextColumn::make('ends_at')->label('Kết thúc')->dateTime('d/m/Y H:i')->sortable(),
            IconColumn::make('is_active')->label('Kích hoạt')->boolean(),
        ])
        ->defaultSort('starts_at', 'desc')
        ->recordActions([EditAction::make()])
        ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlashSales::route('/'),
            'create' => CreateFlashSale::route('/create'),
            'edit' => EditFlashSale::route('/{record}/edit'),
        ];
    }
}
