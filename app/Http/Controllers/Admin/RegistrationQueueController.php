<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AthleteEntry;
use Illuminate\View\View;

class RegistrationQueueController extends Controller
{
    public function index(): View
    {
        return view('admin.registrations.index', [
            'entries' => AthleteEntry::query()->where('status', 'pending')
                ->with(['athlete.club', 'category', 'tournament'])
                ->latest('id')->paginate(25),
        ]);
    }
}
