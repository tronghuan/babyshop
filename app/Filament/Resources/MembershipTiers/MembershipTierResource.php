<?php

namespace App\Filament\Resources\MembershipTiers;

use App\Filament\Resources\MembershipTiers\Pages\CreateMembershipTier;
use App\Filament\Resources\MembershipTiers\Pages\EditMembershipTier;
use App\Filament\Resources\MembershipTiers\Pages\ListMembershipTiers;
use App\Models\MembershipTier;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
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

class MembershipTierResource extends Resource
{
    protected static ?string $model = MembershipTier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Khách hàng thân thiết';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Hạng thành viên';

    protected static ?string $pluralModelLabel = 'Hạng thành viên';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Tên hạng')->required()->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')->label('Slug')->required()->unique(ignoreRecord: true),
            TextInput::make('min_points')->label('Điểm tích lũy tối thiểu')->numeric()->default(0)->required(),
            TextInput::make('earn_multiplier')->label('Hệ số nhân điểm')->numeric()->default(1)->required(),
            TextInput::make('discount_percent')->label('Ưu đãi giảm (%)')->numeric()->default(0),
            ColorPicker::make('color')->label('Màu hạng')->default('#9ca3af'),
            Textarea::make('benefits')->label('Quyền lợi')->rows(2)->columnSpanFull(),
            TextInput::make('sort_order')->label('Thứ tự')->numeric()->default(0),
            Toggle::make('is_active')->label('Kích hoạt')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Hạng')->searchable()->sortable(),
            TextColumn::make('min_points')->label('Điểm tối thiểu')->numeric()->sortable(),
            TextColumn::make('earn_multiplier')->label('Hệ số điểm')->suffix('x'),
            TextColumn::make('discount_percent')->label('Ưu đãi')->suffix('%'),
            TextColumn::make('users_count')->label('Số KH')->counts('users')->badge(),
            IconColumn::make('is_active')->label('Kích hoạt')->boolean(),
        ])
        ->defaultSort('min_points')
        ->recordActions([EditAction::make()])
        ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMembershipTiers::route('/'),
            'create' => CreateMembershipTier::route('/create'),
            'edit' => EditMembershipTier::route('/{record}/edit'),
        ];
    }
}
