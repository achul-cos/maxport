<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\Recaptcha;
use App\Services\ExportSessionFinalizer;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly ExportSessionFinalizer $finalizer) {}

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['nullable', 'in:'.User::ROLE_EXPORTER.','.User::ROLE_BUYER],
            'g-recaptcha-response' => [new Recaptcha],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->input('role') ?: User::ROLE_EXPORTER,
        ]);

        event(new Registered($user));

        Auth::login($user);

        // Signed up right after finishing the guest quiz? Skip the dashboard
        // and take them straight to their result.
        if ($user->isExporter() && ($claimed = $this->finalizer->claimPending($user))) {
            return redirect()->route('products.show', $claimed);
        }

        return redirect(route('dashboard', absolute: false));
    }
}
