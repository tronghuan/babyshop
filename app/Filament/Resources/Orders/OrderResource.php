<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use App\Models\Order;
use App\Services\Shipping\ShippingCarrierManager;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'order_number';

    protected static ?string $modelLabel = 'Đơn hàng';

    protected static ?string $pluralModelLabel = 'Đơn hàng';

    public const STATUS_COLORS = [
        'pending'   => 'warning',
        'confirmed' => 'info',
        'preparing' => 'primary',
        'shipping'  => 'info',
        'delivered' => 'success',
        'cancelled' => 'danger',
    ];

    public const PAYMENT_STATUS_COLORS = [
        'pending'  => 'warning',
        'paid'     => 'success',
        'failed'   => 'danger',
        'refunded' => 'gray',
    ];

    public const PAYMENT_STATUSES = [
        'pending'  => 'Chờ thanh toán',
        'paid'     => 'Đã thanh toán',
        'failed'   => 'Thất bại',
        'refunded' => 'Đã hoàn tiền',
    ];

    /** Orders are created from the storefront, not the admin panel. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Xử lý đơn hàng')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Trạng thái đơn')
                            ->options(Order::STATUSES)
                            ->required(),
                        Select::make('payment_status')
                            ->label('Trạng thái thanh toán')
                            ->options(self::PAYMENT_STATUSES)
                            ->required(),
                        Textarea::make('note')
                            ->label('Ghi chú')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin đơn hàng')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('order_number')->label('Mã đơn hàng'),
                        TextEntry::make('created_at')->label('Ngày đặt')->dateTime('d/m/Y H:i'),
                        TextEntry::make('status')->label('Trạng thái')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => Order::STATUSES[$state] ?? (string) $state)
                            ->color(fn (?string $state): string => self::STATUS_COLORS[$state] ?? 'gray'),
                        TextEntry::make('payment_status')->label('Thanh toán')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => self::PAYMENT_STATUSES[$state] ?? (string) $state)
                            ->color(fn (?string $state): string => self::PAYMENT_STATUS_COLORS[$state] ?? 'gray'),
                        TextEntry::make('payment_method')->label('Phương thức thanh toán')
                            ->formatStateUsing(fn (?string $state): string => Order::PAYMENT_METHODS[$state] ?? (string) $state),
                        TextEntry::make('shipping_method')->label('Phương thức vận chuyển')->placeholder('—'),
                        TextEntry::make('shipping_carrier')->label('Hãng vận chuyển')->placeholder('Chưa tạo vận đơn'),
                        TextEntry::make('tracking_code')->label('Mã vận đơn')->placeholder('—')->copyable(),
                        TextEntry::make('transaction_id')->label('Mã giao dịch TT')->placeholder('—'),
                    ]),
                Section::make('Thông tin khách hàng')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('customer_name')->label('Họ tên'),
                        TextEntry::make('customer_phone')->label('Điện thoại'),
                        TextEntry::make('customer_email')->label('Email')->placeholder('—'),
                        TextEntry::make('full_address')->label('Địa chỉ giao hàng')->columnSpanFull(),
                        TextEntry::make('note')->label('Ghi chú')->placeholder('—')->columnSpanFull(),
                    ]),
                Section::make('Thanh toán')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('subtotal')->label('Tạm tính')->money('VND'),
                        TextEntry::make('shipping_fee')->label('Phí vận chuyển')->money('VND'),
                        TextEntry::make('discount')->label('Giảm giá')->money('VND'),
                        TextEntry::make('total')->label('Tổng cộng')->money('VND')->weight(FontWeight::Bold),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('order_number')
            ->columns([
                TextColumn::make('order_number')
                    ->label('Mã đơn')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Khách hàng')
                    ->searchable(),
                TextColumn::make('customer_phone')
                    ->label('Điện thoại')
                    ->searchable(),
                TextColumn::make('total')
                    ->label('Tổng tiền')
                    ->money('VND')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Order::STATUSES[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => self::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('payment_method')
                    ->label('Thanh toán')
                    ->formatStateUsing(fn (?string $state): string => Order::PAYMENT_METHODS[$state] ?? (string) $state)
                    ->toggleable(),
                TextColumn::make('payment_status')
                    ->label('TT thanh toán')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::PAYMENT_STATUSES[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => self::PAYMENT_STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('created_at')
                    ->label('Ngày đặt')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options(Order::STATUSES),
                SelectFilter::make('payment_status')
                    ->label('Trạng thái thanh toán')
                    ->options(self::PAYMENT_STATUSES),
                SelectFilter::make('payment_method')
                    ->label('Phương thức thanh toán')
                    ->options(Order::PAYMENT_METHODS),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label('Từ ngày'),
                        DatePicker::make('until')->label('Đến ngày'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                self::updateStatusAction(),
                self::createShipmentAction(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Action button that changes status and records a status-history entry. */
    public static function updateStatusAction(): Action
    {
        return Action::make('updateStatus')
            ->label('Cập nhật trạng thái')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('primary')
            ->schema([
                Select::make('status')
                    ->label('Trạng thái mới')
                    ->options(Order::STATUSES)
                    ->required(),
                Textarea::make('note')
                    ->label('Ghi chú')
                    ->rows(2),
            ])
            ->fillForm(fn (Order $record): array => ['status' => $record->status])
            ->action(function (Order $record, array $data): void {
                $record->changeStatus($data['status'], $data['note'] ?? null);
            })
            ->successNotificationTitle('Đã cập nhật trạng thái đơn hàng');
    }

    /** Tạo vận đơn qua hãng vận chuyển (mô phỏng GHN/GHTK). */
    public static function createShipmentAction(): Action
    {
        return Action::make('createShipment')
            ->label('Tạo vận đơn')
            ->icon(Heroicon::OutlinedTruck)
            ->color('info')
            ->visible(fn (Order $record): bool => empty($record->tracking_code))
            ->schema([
                Select::make('carrier')
                    ->label('Hãng vận chuyển')
                    ->options(app(ShippingCarrierManager::class)->options())
                    ->required(),
            ])
            ->action(function (Order $record, array $data): void {
                $carrier = app(ShippingCarrierManager::class)->get($data['carrier']);
                $tracking = $carrier->createShipment($record);
                $record->update([
                    'shipping_carrier' => $carrier->code(),
                    'tracking_code' => $tracking,
                ]);
                if (in_array($record->status, ['pending', 'confirmed', 'preparing'], true)) {
                    $record->changeStatus('shipping', "Đã tạo vận đơn {$tracking} ({$carrier->name()})");
                }
            })
            ->successNotificationTitle('Đã tạo vận đơn');
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
