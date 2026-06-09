<?php

namespace App\Services;

use App\Models\Boost;
use App\Models\Listing;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransBoostService
{
    public function packages(): array
    {
        return [
            'basic' => [
                'name' => 'Basic',
                'amount' => 5000,
                'days' => 3,
                'description' => 'Boost 3 hari',
            ],
            'standard' => [
                'name' => 'Standar',
                'amount' => 10000,
                'days' => 7,
                'description' => 'Boost 7 hari',
            ],
            'premium' => [
                'name' => 'Premium',
                'amount' => 20000,
                'days' => 7,
                'description' => 'Boost prioritas 7 hari',
            ],
        ];
    }

    public function createPayment(Listing $listing, string $packageKey): Boost
    {
        $package = $this->packages()[$packageKey];
        $orderId = 'BJBO-BOOST-'.$listing->id.'-'.Str::upper(Str::random(10));

        $boost = Boost::create([
            'listing_id' => $listing->id,
            'user_id' => $listing->user_id,
            'package_name' => $package['name'],
            'amount' => $package['amount'],
            'midtrans_order_id' => $orderId,
            'payment_status' => 'pending',
        ]);

        $this->configureMidtrans();

        $transaction = Snap::createTransaction([
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $package['amount'],
            ],
            'item_details' => [[
                'id' => $packageKey,
                'price' => $package['amount'],
                'quantity' => 1,
                'name' => 'BJBO Boost '.$package['name'],
            ]],
            'customer_details' => [
                'first_name' => $listing->user->name,
                'email' => $listing->user->email,
            ],
            'custom_field1' => (string) $boost->id,
            'custom_field2' => (string) $listing->id,
        ]);

        $boost->forceFill([
            'midtrans_transaction_id' => $transaction->token ?? null,
        ])->save();

        $boost->snap_token = $transaction->token ?? null;
        $boost->snap_redirect_url = $transaction->redirect_url ?? null;

        return $boost;
    }

    public function configureMidtrans(): void
    {
        Config::$serverKey = (string) config('services.midtrans.server_key');
        Config::$clientKey = (string) config('services.midtrans.client_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = (bool) config('services.midtrans.is_sanitized');
        Config::$is3ds = (bool) config('services.midtrans.is_3ds');
    }
}
