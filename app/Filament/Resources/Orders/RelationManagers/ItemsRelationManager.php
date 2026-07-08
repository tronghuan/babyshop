<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Sản phẩm trong đơn';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('product_name')
            ->columns([
                TextColumn::make('product_name')
                    ->label('Sản phẩm')
                    ->searchable(),
                TextColumn::make('variant_name')
                    ->label('Biến thể')
                    ->placeholder('—'),
                TextColumn::make('sku')
                    ->label('SKU'),
                TextColumn::make('price')
                    ->label('Đơn giá')
                    ->money('VND'),
                TextColumn::make('quantity')
                    ->label('Số lượng'),
                TextColumn::make('subtotal')
                    ->label('Thành tiền')
                    ->money('VND'),
            ]);
    }
}
