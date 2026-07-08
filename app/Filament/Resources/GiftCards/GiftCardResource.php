<?php

namespace App\Filament\Resources\GiftCards;

use App\Filament\Resources\GiftCards\Pages\CreateGiftCard;
use App\Filament\Resources\GiftCards\Pages\EditGiftCard;
use App\Filament\Resources\GiftCards\Pages\ListGiftCards;
use App\Models\GiftCard;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class GiftCardResource extends Resource
{
    protected static ?string $model = GiftCard::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Khuyến mãi';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $modelLabel = 'Thẻ quà tặng';

    protected static ?string $pluralModelLabel = 'Thẻ quà tặng';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Mã thẻ')->maxLength(50)->unique(ignoreRecord: true)
                ->helperText('Để trống để tự sinh mã.'),
            TextInput::make('initial_balance')->label('Mệnh giá')->numeric()->required(),
            TextInput::make('balance')->label('Số dư hiện tại')->numeric()
                ->helperText('Để trống khi tạo mới sẽ bằng mệnh giá.'),
            TextInput::make('recipient_email')->label('Email người nhận')->email(),
            DateTimePicker::make('expires_at')->label('Hết hạn'),
            Toggle::make('is_active')->label('Kích hoạt')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->label('Mã')->searchable()->badge()->copyable(),
            TextColumn::make('initial_balance')->label('Mệnh giá')->numeric()->sortable(),
            TextColumn::make('balance')->label('Số dư')->numeric()->sortable(),
            TextColumn::make('expires_at')->label('Hết hạn')->dateTime('d/m/Y')->placeholder('Không'),
            IconColumn::make('is_active')->label('Kích hoạt')->boolean(),
        ])
        ->recordActions([EditAction::make()])
        ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGiftCards::route('/'),
            'create' => CreateGiftCard::route('/create'),
            'edit' => EditGiftCard::route('/{record}/edit'),
        ];
    }
}
