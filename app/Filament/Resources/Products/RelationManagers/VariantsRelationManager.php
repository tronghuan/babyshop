<?php

namespace App\Filament\Resources\Products\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Biến thể';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('sku')
                    ->label('Mã SKU')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Tên biến thể')
                    ->maxLength(255),
                KeyValue::make('options')
                    ->label('Tùy chọn (màu, size...)')
                    ->keyLabel('Thuộc tính')
                    ->valueLabel('Giá trị')
                    ->columnSpanFull(),
                TextInput::make('price')
                    ->label('Giá riêng (₫)')
                    ->numeric()
                    ->minValue(0)
                    ->nullable(),
                TextInput::make('sale_price')
                    ->label('Giá khuyến mãi (₫)')
                    ->numeric()
                    ->minValue(0)
                    ->nullable(),
                TextInput::make('stock')
                    ->label('Tồn kho')
                    ->numeric()
                    ->default(0)
                    ->required(),
                TextInput::make('low_stock_threshold')
                    ->label('Ngưỡng sắp hết')
                    ->numeric()
                    ->default(5)
                    ->required(),
                TextInput::make('weight')
                    ->label('Cân nặng (gram)')
                    ->numeric()
                    ->minValue(0)
                    ->nullable(),
                Toggle::make('is_active')
                    ->label('Kích hoạt')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku')
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Tên biến thể')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Giá')
                    ->money('VND')
                    ->placeholder('Theo SP'),
                TextColumn::make('stock')
                    ->label('Tồn kho')
                    ->badge()
                    ->color(fn ($record): string => $record->is_low_stock ? 'danger' : 'success'),
                IconColumn::make('is_active')
                    ->label('Kích hoạt')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
