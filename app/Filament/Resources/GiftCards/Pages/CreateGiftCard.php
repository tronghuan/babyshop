<?php

namespace App\Filament\Resources\GiftCards\Pages;

use App\Filament\Resources\GiftCards\GiftCardResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateGiftCard extends CreateRecord
{
    protected static string $resource = GiftCardResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['code'])) {
            do {
                $data['code'] = 'GC' . Str::upper(Str::random(10));
            } while (\App\Models\GiftCard::where('code', $data['code'])->exists());
        }
        if (! isset($data['balance']) || $data['balance'] === null || $data['balance'] === '') {
            $data['balance'] = $data['initial_balance'] ?? 0;
        }

        return $data;
    }
}
