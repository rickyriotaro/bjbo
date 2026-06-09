<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class ReportController extends Controller
{
    public function listing(StoreReportRequest $request, Listing $listing): RedirectResponse
    {
        $listing->reports()->create([
            'reporter_id' => $request->user()->id,
            'reason' => $request->validated('reason'),
            'description' => $request->validated('description'),
            'status' => 'open',
        ]);

        return back()->with('success', 'Laporan listing berhasil dikirim.');
    }

    public function user(StoreReportRequest $request, User $user): RedirectResponse
    {
        $user->reports()->create([
            'reporter_id' => $request->user()->id,
            'reason' => $request->validated('reason'),
            'description' => $request->validated('description'),
            'status' => 'open',
        ]);

        return back()->with('success', 'Laporan profil berhasil dikirim.');
    }
}
