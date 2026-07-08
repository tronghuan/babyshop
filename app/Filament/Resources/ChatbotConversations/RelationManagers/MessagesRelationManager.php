<?php

namespace App\Filament\Resources\ChatbotConversations\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'Nội dung hội thoại';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('content')
            ->defaultSort('created_at')
            ->columns([
                TextColumn::make('role')
                    ->label('Vai trò')
                    ->formatStateUsing(fn (string $state) => $state === 'user' ? '👤 Khách' : '🤖 Bot')
                    ->badge(),
                TextColumn::make('content')->label('Nội dung')->wrap()->limit(200),
                TextColumn::make('intent')->label('Ý định')->badge()->placeholder('—'),
                TextColumn::make('created_at')->label('Lúc')->dateTime('H:i:s')->toggleable(),
            ]);
    }
}
