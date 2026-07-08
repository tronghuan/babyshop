<?php

namespace App\Filament\Resources\Subscriptions;

use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Models\Subscription;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static string|UnitEnum|null $navigationGroup = 'Khuyến mãi';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'Đăng ký định kỳ';

    protected static ?string $pluralModelLabel = 'Đăng ký định kỳ';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('user.name')->label('Khách hàng')->searchable(),
            TextColumn::make('product.name')->label('Sản phẩm')->searchable()->limit(40),
            TextColumn::make('quantity')->label('SL'),
            TextColumn::make('interval')
                ->label('Chu kỳ')
                ->formatStateUsing(fn ($state) => Subscription::INTERVALS[$state] ?? $state)
                ->badge(),
            TextColumn::make('next_delivery_at')->label('Giao kế tiếp')->date('d/m/Y')->sortable(),
            TextColumn::make('status')->label('Trạng thái')
                ->formatStateUsing(fn ($state) => ['active' => 'Đang chạy', 'paused' => 'Tạm dừng', 'cancelled' => 'Đã hủy'][$state] ?? $state)
                ->badge()
                ->color(fn ($state) => ['active' => 'success', 'paused' => 'warning', 'cancelled' => 'gray'][$state] ?? 'gray'),
        ])
        ->defaultSort('next_delivery_at')
        ->filters([
            SelectFilter::make('status')->options(['active' => 'Đang chạy', 'paused' => 'Tạm dừng', 'cancelled' => 'Đã hủy']),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptions::route('/'),
        ];
    }
}
