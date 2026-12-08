<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientDetails;
use App\Models\User;
use App\Rules\PasswordBytes;
use App\Support\Hospital;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function loginPage(Request $request)
    {
        return $this->entry($request, 'auth.login');
    }

    public function registerPage(Request $request)
    {
        return $this->entry($request, 'auth.register');
    }

    private function entry(Request $request, string $view)
    {
        if ($request->boolean('booking')) {
            $booking = $request->validate([
                'department' => 'nullable|integer|min:1', 'doctor' => 'nullable|integer|min:1',
                'date' => 'nullable|date_format:Y-m-d', 'time' => 'nullable|date_format:H:i',
            ]);
            $request->session()->put('url.intended', route('booking', array_filter($booking)));
        }

        return view($view);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => ['required', 'string', new PasswordBytes]]);
        if (! Auth::attempt($data + ['active' => true])) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match an active account.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function register(Request $request)
    {
        $data = $request->validate(array_replace(PatientDetails::demographics(), [
            'email' => 'required|email|max:190|unique:users,email',
            'password' => ['required', PasswordRule::min(12), new PasswordBytes],
            'password_confirmation' => ['required', 'same:password'],
            'terms_accepted' => ['accepted'],
        ]), [
            'password_confirmation.same' => 'The passwords must match.',
            'terms_accepted.accepted' => 'Agree to the Terms of Use and acknowledge the Privacy Policy to register.',
        ]);
        $user = DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $patientDetails = collect($data)->only(array_keys(PatientDetails::demographics()))->all();
            $patient = $user->patient()->create($patientDetails + ['number' => 'PT-'.Str::upper(Str::random(16))]);
            Hospital::audit('patient.registered', $patient);

            return $user;
        });
        Auth::login($user->refresh());
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function forgot(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        if (config('mail.default') === 'smtp') {
            Password::sendResetLink(['email' => $request->email, 'active' => true]);

            return back()->with('status', 'If the address matches an active account, you can receive a reset link by email.');
        }

        return back()->with('status', 'Email password reset is unavailable. Contact the hospital for account assistance.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(12), new PasswordBytes]]);
        $result = Password::reset($data + ['active' => true], function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            event(new PasswordReset($user));
        });
        if ($result !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __($result)]);
        }

        return redirect()->route('login')->with('status', 'Your password has been updated.');
    }
}
