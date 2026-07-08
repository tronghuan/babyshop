<?php

namespace App\Filament\Resources\Newsletters;

use App\Filament\Resources\Newsletters\Pages\CreateNewsletter;
use App\Filament\Resources\Newsletters\Pages\EditNewsletter;
use App\Filament\Resources\Newsletters\Pages\ListNewsletters;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Mail;
use UnitEnum;

class NewsletterResource extends Resource
{
    protected static ?string $model = Newsletter::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Email & Bản tin';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'subject';

    protected static ?string $modelLabel = 'Bản tin';

    protected static ?string $pluralModelLabel = 'Bản tin';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('subject')->label('Tiêu đề')->required()->maxLength(255),
            Textarea::make('body')->label('Nội dung (hỗ trợ Markdown)')->rows(10)->required()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('subject')->label('Tiêu đề')->searchable()->limit(50),
            IconColumn::make('is_sent')->label('Đã gửi')->boolean()->state(fn (Newsletter $r) => $r->is_sent),
            TextColumn::make('recipients_count')->label('Người nhận')->badge(),
            TextColumn::make('sent_at')->label('Thời điểm gửi')->dateTime('d/m/Y H:i')->placeholder('Chưa gửi'),
        ])
        ->defaultSort('created_at', 'desc')
        ->recordActions([
            EditAction::make(),
            Action::make('send')
                ->label('Gửi')
                ->icon(Heroicon::PaperAirplane)
                ->color('success')
                ->visible(fn (Newsletter $r) => ! $r->is_sent)
                ->requiresConfirmation()
                ->modalDescription('Gửi bản tin này tới tất cả người đăng ký đang hoạt động?')
                ->action(function (Newsletter $record) {
                    $subscribers = NewsletterSubscriber::active()->get();
                    foreach ($subscribers as $sub) {
                        Mail::to($sub->email)->queue(new NewsletterMail($record, $sub));
                    }
                    $record->update(['sent_at' => now(), 'recipients_count' => $subscribers->count()]);
                }),
        ])
        ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletters::route('/'),
            'create' => CreateNewsletter::route('/create'),
            'edit' => EditNewsletter::route('/{record}/edit'),
        ];
    }
}
