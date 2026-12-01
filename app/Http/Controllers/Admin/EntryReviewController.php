<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AthleteEntry;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EntryReviewController extends Controller
{
    public function approve(Request $request, AthleteEntry $entry, AuditLogger $audit): RedirectResponse
    {
        return $this->decide($request, $entry, $audit, 'approved', null);
    }

    public function reject(Request $request, AthleteEntry $entry, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['reject_reason' => ['required', 'string', 'max:500']]);

        return $this->decide($request, $entry, $audit, 'rejected', $data['reject_reason']);
    }

    private function decide(Request $request, AthleteEntry $entry, AuditLogger $audit, string $status, ?string $reason): RedirectResponse
    {
        if (($entry->isInDraw() || $entry->category?->bracket()->exists() || $entry->category?->patternBouts()->exists()) && $entry->status !== $status) {
            return back()->withErrors(['registration' => 'This category has scheduled competition and its registration cannot be changed.']);
        }

        $old = $entry->only(['status', 'reject_reason']);

        $entry->update(['status' => $status, 'reviewed_by' => $request->user()->id, 'reject_reason' => $reason]);
        $audit->log("registration.{$status}", $entry, $reason, $old, $entry->only(['status', 'reject_reason']));

        return back()->with('status', "Registration {$status}.");
    }
}
