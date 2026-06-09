<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorizeAdmin($request);

        $reports = Report::query()
            ->with(['reporter:id,name,email', 'reportable'])
            ->latest()
            ->paginate(20)
            ->through(fn (Report $report) => $this->reportData($report));

        return Inertia::render('Admin/Index', [
            'reports' => $reports,
        ]);
    }

    public function resolve(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $report->update([
            'status' => 'resolved',
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
        ]);

        return back()->with('success', 'Laporan ditandai selesai.');
    }

    public function suspendListing(Request $request, Listing $listing): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $listing->update(['status' => 'rejected']);

        return back()->with('success', 'Listing berhasil disuspend.');
    }

    public function suspendUser(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin($request);

        $user->update(['status' => 'suspended']);

        return back()->with('success', 'Akun berhasil disuspend.');
    }

    private function reportData(Report $report): array
    {
        $reportable = $report->reportable;

        return [
            'id' => $report->id,
            'reason' => $report->reason,
            'reason_label' => $this->reasonLabel($report->reason),
            'description' => $report->description,
            'status' => $report->status,
            'created_at' => $report->created_at->diffForHumans(),
            'reporter' => [
                'id' => $report->reporter->id,
                'name' => $report->reporter->name,
                'email' => $report->reporter->email,
            ],
            'target' => [
                'type' => $reportable instanceof Listing ? 'listing' : 'user',
                'id' => $reportable?->id,
                'title' => $reportable instanceof Listing ? $reportable->title : $reportable?->name,
                'status' => $reportable?->status,
            ],
        ];
    }

    private function reasonLabel(string $reason): string
    {
        return [
            'fraud' => 'Penipuan',
            'unfair_price' => 'Harga Tidak Wajar',
            'inappropriate_content' => 'Konten Tidak Sesuai',
            'spam' => 'Spam',
            'other' => 'Lainnya',
        ][$reason] ?? $reason;
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_admin, 403);
    }
}
