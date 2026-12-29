<?php

namespace App\Http\Controllers;

use App\Models\ExporterProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Data usaha eksportir: diisi sekali per akun, dipakai semua dokumen. */
class ExporterProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.business', [
            'profile' => $request->user()->exporterProfile ?? new ExporterProfile,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:200'],
            'business_address' => ['required', 'string', 'max:1000'],
            'identity_type' => ['required', Rule::in(['NIB', 'NPWP'])],
            'identity_number' => ['required', 'string', 'regex:/^[0-9]+$/', $request->input('identity_type') === 'NIB' ? 'digits:13' : 'digits_between:15,16'],
            'contact_email' => ['required', 'email:rfc', 'max:254'],
            'contact_phone' => ['required', 'string', 'regex:/^\+?[0-9\s()\-]{7,25}$/'],
        ], [
            'identity_number' => 'An NIB must contain 13 digits, and an NPWP must contain 15 or 16 digits.',
        ]);

        $request->user()->exporterProfile()->updateOrCreate([], $validated);

        return redirect()->route('business.edit')->with('success', 'Business profile saved.');
    }
}
