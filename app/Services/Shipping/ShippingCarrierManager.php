<?php

namespace App\Services\Shipping;

use InvalidArgumentException;

class ShippingCarrierManager
{
    /** @return array<string, ShippingCarrier> */
    public function all(): array
    {
        return [
            'ghn' => new GhnCarrier(),
            'ghtk' => new GhtkCarrier(),
        ];
    }

    public function get(string $code): ShippingCarrier
    {
        $carriers = $this->all();
        if (! isset($carriers[$code])) {
            throw new InvalidArgumentException("Hãng vận chuyển không hợp lệ: {$code}");
        }
        return $carriers[$code];
    }

    /** Danh sách [code => name] cho dropdown. */
    public function options(): array
    {
        return collect($this->all())->map(fn (ShippingCarrier $c) => $c->name())->all();
    }
}
