<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ProcessSubscriptions extends Command
{
    protected $signature = 'subscriptions:process';

    protected $description = 'Tạo đơn hàng tự động cho các đăng ký giao định kỳ đến hạn';

    public function handle(): int
    {
        $due = Subscription::active()
            ->whereNotNull('next_delivery_at')
            ->whereDate('next_delivery_at', '<=', now())
            ->with(['user', 'product', 'variant'])
            ->get();

        $created = 0;
        foreach ($due as $sub) {
            if (! $sub->product || ! $sub->user) {
                continue;
            }
            $address = $sub->user->defaultAddress();
            if (! $address) {
                $this->warn("Bỏ qua sub #{$sub->id}: khách chưa có địa chỉ.");
                continue;
            }

            $order = DB::transaction(function () use ($sub, $address) {
                $lineTotal = (float) $sub->price * $sub->quantity;

                $order = Order::create([
                    'order_number' => Order::generateNumber(),
                    'user_id' => $sub->user_id,
                    'customer_name' => $address->receiver_name,
                    'customer_phone' => $address->phone,
                    'customer_email' => $sub->user->email,
                    'province' => $address->province,
                    'district' => $address->district,
                    'ward' => $address->ward,
                    'address_line' => $address->address_line,
                    'note' => 'Đơn giao định kỳ (subscription #' . $sub->id . ')',
                    'subtotal' => $lineTotal,
                    'shipping_fee' => 0,
                    'total' => $lineTotal,
                    'payment_method' => 'cod',
                    'payment_status' => 'pending',
                    'status' => 'pending',
                ]);

                $order->items()->create([
                    'product_id' => $sub->product_id,
                    'product_variant_id' => $sub->product_variant_id,
                    'product_name' => $sub->product->name,
                    'variant_name' => $sub->variant?->name,
                    'sku' => $sub->variant?->sku ?? $sub->product->sku,
                    'price' => $sub->price,
                    'quantity' => $sub->quantity,
                    'subtotal' => $lineTotal,
                ]);

                $order->statusHistories()->create(['status' => 'pending', 'note' => 'Tạo tự động từ đăng ký định kỳ']);

                if ($sub->product_variant_id) {
                    ProductVariant::where('id', $sub->product_variant_id)
                        ->where('stock', '>=', $sub->quantity)
                        ->decrement('stock', $sub->quantity);
                }

                $sub->update(['next_delivery_at' => $sub->advanceFrom($sub->next_delivery_at)]);

                return $order;
            });

            if ($order->customer_email) {
                Mail::to($order->customer_email)->queue(new \App\Mail\OrderPlacedMail($order));
            }
            $created++;
        }

        $this->info("Đã tạo {$created} đơn giao định kỳ.");

        return self::SUCCESS;
    }
}
