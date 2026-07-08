<?php

namespace App\Filament\Resources\Affiliates;

use App\Filament\Resources\Affiliates\Pages\EditAffiliate;
use App\Filament\Resources\Affiliates\Pages\ListAffiliates;
use App\Models\Affiliate;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AffiliateResource extends Resource
{
    protected static ?string $model = Affiliate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Khuyến mãi';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $modelLabel = 'Cộng tác viên';

    protected static ?string $pluralModelLabel = 'Cộng tác viên (Affiliate)';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Mã')->disabled(),
            TextInput::make('commission_rate')->label('Tỉ lệ hoa hồng (%)')->numeric()->required(),
            TextInput::make('balance')->label('Số dư')->numeric(),
            TextInput::make('total_earned')->label('Tổng hoa hồng')->numeric()->disabled(),
            Toggle::make('is_active')->label('Kích hoạt')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('user.name')->label('Khách hàng')->searchable(),
            TextColumn::make('code')->label('Mã')->badge()->searchable(),
            TextColumn::make('commission_rate')->label('% HH')->suffix('%'),
            TextColumn::make('clicks')->label('Clicks')->sortable(),
            TextColumn::make('conversions_count')->label('Đơn')->counts('conversions')->badge(),
            TextColumn::make('total_earned')->label('Tổng HH')->numeric()->sortable(),
            TextColumn::make('balance')->label('Số dư')->numeric(),
            IconColumn::make('is_active')->label('Kích hoạt')->boolean(),
        ])
        ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAffiliates::route('/'),
            'edit' => EditAffiliate::route('/{record}/edit'),
        ];
    }
}
