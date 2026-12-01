<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ring;
use App\Services\PatternScheduleService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PatternScheduleController extends Controller
{
    public function store(Request $request, Category $category, PatternScheduleService $schedule): RedirectResponse
    {
        $data = $request->validate(['ring_id' => ['required', 'exists:rings,id']]);

        try {
            $schedule->schedule($category, Ring::query()->findOrFail($data['ring_id']), $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['schedule' => $exception->getMessage()]);
        }

        return redirect()->route('admin.categories.show', $category)->with('status', 'Pattern performances scheduled.');
    }
}
