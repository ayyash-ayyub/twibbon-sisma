<?php

namespace App\Http\Controllers;

use App\Models\Presensi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PresensiController extends Controller
{
    public function show(User $user): View
    {
        return view('presensi.show', ['user' => $user]);
    }

    public function store(User $user): RedirectResponse
    {
        Presensi::create([
            'user_id' => $user->id,
            'unit_kerja' => $user->unit_kerja,
            'jam' => now()->format('H:i:s'),
        ]);

        return redirect()
            ->route('presensi.show', $user)
            ->with('status', 'Presensi berhasil dicatat pada ' . now()->format('H:i:s'));
    }
}
