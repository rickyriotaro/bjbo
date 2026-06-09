<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWantToBuyRequest;
use App\Models\Conversation;
use App\Models\WantToBuy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WantToBuyController extends Controller
{
    public function index(Request $request): Response
    {
        $wtbs = WantToBuy::query()
            ->with('user:id,name,avatar_url,district,city')
            ->where('status', 'active')
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (WantToBuy $wantToBuy) => $this->wantToBuyData($wantToBuy));

        return Inertia::render('Wtb/Index', [
            'wtbs' => $wtbs,
            'categories' => $this->categories(),
            'districts' => $this->districts(),
        ]);
    }

    public function store(StoreWantToBuyRequest $request): RedirectResponse
    {
        $request->user()->wantToBuys()->create($request->validated() + [
            'city' => 'Bengkalis',
            'status' => 'active',
        ]);

        return redirect()->route('wtb.index')->with('success', 'Posting WTB berhasil dibuat.');
    }

    public function updateStatus(Request $request, WantToBuy $wantToBuy): RedirectResponse
    {
        abort_unless($wantToBuy->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:active,fulfilled'],
        ]);

        $wantToBuy->update(['status' => $validated['status']]);

        return back()->with('success', 'Status WTB berhasil diperbarui.');
    }

    public function chat(Request $request, WantToBuy $wantToBuy): RedirectResponse
    {
        abort_unless($wantToBuy->status === 'active', 404);
        abort_if($wantToBuy->user_id === $request->user()->id, 422, 'Tidak bisa chat posting WTB sendiri.');

        $conversation = Conversation::firstOrCreate([
            'want_to_buy_id' => $wantToBuy->id,
            'buyer_id' => $wantToBuy->user_id,
            'seller_id' => $request->user()->id,
        ], [
            'last_message_at' => now(),
        ]);

        return redirect()->route('messages.show', $conversation);
    }

    private function wantToBuyData(WantToBuy $wantToBuy): array
    {
        return [
            'id' => $wantToBuy->id,
            'title' => $wantToBuy->title,
            'category' => $wantToBuy->category,
            'description' => $wantToBuy->description,
            'budget_min' => $wantToBuy->budget_min,
            'budget_max' => $wantToBuy->budget_max,
            'district' => $wantToBuy->district,
            'status' => $wantToBuy->status,
            'status_label' => $wantToBuy->status === 'fulfilled' ? 'Sudah Mendapatkan' : 'Aktif Mencari',
            'created_at' => $wantToBuy->created_at->diffForHumans(),
            'buyer' => [
                'id' => $wantToBuy->user->id,
                'name' => $wantToBuy->user->name,
                'avatar_url' => $wantToBuy->user->avatar_url,
                'location' => $wantToBuy->user->district ?: $wantToBuy->user->city,
            ],
        ];
    }

    private function categories(): array
    {
        return ['Elektronik', 'Kendaraan', 'Properti', 'Rumah Tangga', 'Fashion', 'Hobi', 'Jasa', 'Lainnya'];
    }

    private function districts(): array
    {
        return [
            'Bantan',
            'Bengkalis',
            'Bukit Batu',
            'Mandau',
            'Pinggir',
            'Rupat',
            'Rupat Utara',
            'Siak Kecil',
            'Talang Muandau',
        ];
    }
}
