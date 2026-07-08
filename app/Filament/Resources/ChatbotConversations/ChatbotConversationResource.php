<?php

namespace App\Filament\Resources\ChatbotConversations;

use App\Filament\Resources\ChatbotConversations\Pages\ListChatbotConversations;
use App\Filament\Resources\ChatbotConversations\Pages\ViewChatbotConversation;
use App\Filament\Resources\ChatbotConversations\RelationManagers\MessagesRelationManager;
use App\Models\ChatbotConversation;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ChatbotConversationResource extends Resource
{
    protected static ?string $model = ChatbotConversation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'AI Chatbot';

    protected static ?string $modelLabel = 'Hội thoại chatbot';

    protected static ?string $pluralModelLabel = 'Hội thoại chatbot';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin hội thoại')->columns(2)->schema([
                TextEntry::make('user.name')->label('Khách hàng')->placeholder('Khách vãng lai'),
                TextEntry::make('session_id')->label('Phiên'),
                TextEntry::make('tags')
                    ->label('Tag hành vi')
                    ->badge()
                    ->placeholder('—')
                    ->columnSpanFull(),
                TextEntry::make('created_at')->label('Bắt đầu')->dateTime('d/m/Y H:i'),
                TextEntry::make('updated_at')->label('Cập nhật')->dateTime('d/m/Y H:i'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('user.name')->label('Khách hàng')->placeholder('Khách vãng lai')->searchable(),
            TextColumn::make('session_id')->label('Phiên')->limit(12)->toggleable(),
            TextColumn::make('messages_count')->label('Số tin')->counts('messages')->badge(),
            TextColumn::make('tags')
                ->label('Tag hành vi')
                ->badge()
                ->separator(',')
                ->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : $state)
                ->limit(60),
            TextColumn::make('updated_at')->label('Cập nhật')->dateTime('d/m/Y H:i')->sortable(),
        ])
        ->defaultSort('updated_at', 'desc')
        ->recordActions([ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [MessagesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChatbotConversations::route('/'),
            'view' => ViewChatbotConversation::route('/{record}'),
        ];
    }
}
