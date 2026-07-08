<?php

namespace App\Filament\Resources\NewsletterSubscribers;

use App\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Email & Bản tin';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Người đăng ký';

    protected static ?string $pluralModelLabel = 'Người đăng ký bản tin';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('email')->label('Email')->searchable()->copyable(),
            TextColumn::make('name')->label('Tên')->searchable()->placeholder('—'),
            IconColumn::make('is_active')->label('Đang nhận')->boolean(),
            TextColumn::make('subscribed_at')->label('Ngày đăng ký')->dateTime('d/m/Y')->sortable(),
        ])
        ->defaultSort('created_at', 'desc')
        ->filters([TernaryFilter::make('is_active')->label('Đang nhận')])
        ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletterSubscribers::route('/'),
        ];
    }
}
