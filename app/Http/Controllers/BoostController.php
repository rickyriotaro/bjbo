<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBoostRequest;
use App\Models\Boost;
use App\Models\Listing;
use App\Services\MidtransBoostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BoostController extends Controller
{
    public function index(MidtransBoostService $service): Response
    {
        $listings = request()->user()
            ->listings()
            ->whereIn('status', ['available', 'reserved'])
            ->with('photos')
            ->latest()
            ->get()
            ->map(fn (Listing $listing) => [
                'id' => $listing->id,
                'title' => $listing->title,
                'photo_url' => $listing->photos->first()?->thumbnail_url,
                'is_boosted' => $listing->is_boosted && $listing->boost_expires_at?->isFuture(),
                'boost_expires_at' => $listing->boost_expires_at?->format('d M Y H:i'),
            ]);

        return Inertia::render('Seller/Boosts/Index', [
            'listings' => $listings,
            'packages' => $service->packages(),
            'midtransClientKey' => config('services.midtrans.client_key'),
            'isProduction' => (bool) config('services.midtrans.is_production'),
        ]);
    }

    public function store(StoreBoostRequest $request, Listing $listing, MidtransBoostService $service): JsonResponse
    {
        $boost = $service->createPayment($listing->load('user'), $request->validated('package'));

        return response()->json([
            'boost_id' => $boost->id,
            'snap_token' => $boost->snap_token,
            'redirect_url' => $boost->snap_redirect_url,
        ], 201);
    }

    public function webhook(Request $request, MidtransBoostService $service): JsonResponse
    {
        $payload = $request->all();
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.config('services.midtrans.server_key'));
        abort_unless(hash_equals($expectedSignature, $signature), 403);

        $boost = Boost::where('midtrans_order_id', $orderId)->firstOrFail();
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');

        if (in_array($transactionStatus, ['capture', 'settlement'], true) && $fraudStatus === 'accept') {
            $this->activateBoost($boost, $service);
        } elseif ($transactionStatus === 'pending') {
            $boost->update(['payment_status' => 'pending']);
        } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
            $boost->update(['payment_status' => $transactionStatus === 'expire' ? 'expired' : 'failed']);
        }

        return response()->json(['ok' => true]);
    }

    public function finish(): RedirectResponse
    {
        return redirect()->route('seller.boosts.index')->with('success', 'Pembayaran boost sedang diproses.');
    }

    private function activateBoost(Boost $boost, MidtransBoostService $service): void
    {
        if ($boost->payment_status === 'paid') {
            return;
        }

        $package = collect($service->packages())->firstWhere('name', $boost->package_name);
        $days = $package['days'] ?? 3;
        $startsAt = now();
        $endsAt = now()->addDays($days);

        $boost->update([
            'payment_status' => 'paid',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ]);

        $boost->listing()->update([
            'is_boosted' => true,
            'boost_expires_at' => $endsAt,
        ]);
    }
}
