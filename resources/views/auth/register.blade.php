@extends('layouts.site')
@section('title', 'Patient registration')
@section('content')
<section class="registration">
    <div class="registration-shell">
        <header class="registration-heading">
            <div>
                <h1>Create your patient account</h1>
                <p>Book appointments and securely access your care information.</p>
            </div>
            <div class="registration-sign-in">
                <p>Already registered? <a href="{{ route('login', request()->only('booking','department','doctor','date','time')) }}">Sign in</a></p>
                <p class="registration-linking">Have a patient number? Ask reception to link your existing record.</p>
            </div>
        </header>

        <form class="registration-card" method="POST" action="{{ route('register.store') }}">
            @csrf
            @if($errors->any())
                <div class="feedback error registration-feedback" role="alert">
                    <strong>We couldn’t register your account. Review the highlighted fields.</strong>
                </div>
            @endif

            <fieldset class="registration-section">
                <legend>Patient details</legend>
                @include('shared.patient-fields', ['requiredEmail' => true, 'markOptional' => true])
            </fieldset>

            <fieldset class="registration-section registration-security">
                <legend>Account security</legend>
                <div class="form-grid">
                    <x-form-field name="password" label="Password" type="password" autocomplete="new-password"
                        hint="Use at least 12 characters." minlength="12" required password-toggle />
                    <x-form-field name="password_confirmation" label="Confirm password" type="password"
                        autocomplete="new-password" required password-toggle />
                </div>
            </fieldset>

            <div class="registration-footer">
                <div class="registration-consent">
                    <label class="check" for="terms_accepted">
                        <input id="terms_accepted" name="terms_accepted" type="checkbox" value="1" required
                            @checked(old('terms_accepted')) @error('terms_accepted') aria-invalid="true" aria-describedby="terms-error" @enderror>
                        I agree to the Terms of Use and acknowledge the Privacy Policy.
                    </label>
                    <div class="registration-policies">
                        <a href="{{ route('site.terms') }}" target="_blank" rel="noopener" aria-label="Terms of Use (opens in a new tab)">Terms of Use</a>
                        <a href="{{ route('site.privacy') }}" target="_blank" rel="noopener" aria-label="Privacy Policy (opens in a new tab)">Privacy Policy</a>
                    </div>
                    @error('terms_accepted')<p id="terms-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn primary">Register</button>
            </div>
        </form>
    </div>
</section>
@endsection
