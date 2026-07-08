<?php

namespace App\Filament\Resources\Promotions;

use App\Filament\Resources\Promotions\Pages\CreatePromotion;
use App\Filament\Resources\Promotions\Pages\EditPromotion;
use App\Filament\Resources\Promotions\Pages\ListPromotions;
use App\Models\Promotion;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class PromotionResource extends Resource
{
    protected static ?string $model = Promotion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Khuyến mãi';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Khuyến mãi / Mã giảm giá';

    protected static ?string $pluralModelLabel = 'Khuyến mãi / Mã giảm giá';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin')->schema([
                TextInput::make('name')->label('Tên chương trình')->required()->maxLength(255),
                TextInput::make('code')->label('Mã (để trống nếu là quy tắc tự động)')
                    ->maxLength(50)->unique(ignoreRecord: true),
                Textarea::make('description')->label('Mô tả')->rows(2)->columnSpanFull(),
            ])->columns(2),

            Section::make('Giá trị giảm')->schema([
                Select::make('type')->label('Loại')->required()->default('percentage')
                    ->options(['percentage' => 'Giảm theo %', 'fixed' => 'Giảm số tiền', 'free_shipping' => 'Miễn phí ship'])
                    ->live(),
                TextInput::make('value')->label('Giá trị (% hoặc số tiền)')->numeric()->default(0)
                    ->visible(fn ($get) => $get('type') !== 'free_shipping'),
                TextInput::make('max_discount')->label('Giảm tối đa (cho %)')->numeric()
                    ->visible(fn ($get) => $get('type') === 'percentage'),
                TextInput::make('min_subtotal')->label('Đơn tối thiểu')->numeric(),
            ])->columns(2),

            Section::make('Phạm vi & điều kiện')->schema([
                Select::make('scope')->label('Áp dụng cho')->default('all')
                    ->options(['all' => 'Toàn bộ', 'category' => 'Danh mục', 'product' => 'Sản phẩm']),
                Toggle::make('is_auto')->label('Tự động áp (không cần mã)')->default(false),
                Toggle::make('stackable')->label('Cho phép cộng dồn')->default(false),
                Toggle::make('is_active')->label('Kích hoạt')->default(true),
                TextInput::make('usage_limit')->label('Tổng lượt dùng')->numeric(),
                TextInput::make('usage_limit_per_user')->label('Lượt/khách')->numeric(),
                DateTimePicker::make('starts_at')->label('Bắt đầu'),
                DateTimePicker::make('ends_at')->label('Kết thúc'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Tên')->searchable()->sortable(),
            TextColumn::make('code')->label('Mã')->badge()->placeholder('Tự động'),
            TextColumn::make('type')->label('Loại')
                ->formatStateUsing(fn ($state) => ['percentage' => '%', 'fixed' => 'Số tiền', 'free_shipping' => 'Free ship'][$state] ?? $state)
                ->badge(),
            TextColumn::make('value')->label('Giá trị')->numeric(),
            TextColumn::make('used_count')->label('Đã dùng')->sortable(),
            IconColumn::make('is_auto')->label('Tự động')->boolean(),
            IconColumn::make('is_active')->label('Kích hoạt')->boolean(),
            TextColumn::make('ends_at')->label('Hết hạn')->dateTime('d/m/Y')->toggleable(),
        ])
        ->filters([
            TernaryFilter::make('is_active')->label('Kích hoạt'),
            TernaryFilter::make('is_auto')->label('Tự động'),
        ])
        ->recordActions([EditAction::make()])
        ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromotions::route('/'),
            'create' => CreatePromotion::route('/create'),
            'edit' => EditPromotion::route('/{record}/edit'),
        ];
    }
}
