<div class="form-grid">
    <x-form-field name="name" label="Full name" :value="old('name', $patient->name ?? '')"
        autocomplete="name" maxlength="150" required :readonly="$contactOnly ?? false" />
    <x-form-field name="email" label="Email address" type="email" :value="old('email', $patient->email ?? '')"
        autocomplete="email" :required="$requiredEmail ?? false" :readonly="$contactOnly ?? false" />
    <x-form-field name="phone" label="Phone number" type="tel" :value="old('phone', $patient->phone ?? '')"
        autocomplete="tel" required />
    <x-form-field name="birth_date" label="Date of birth" type="date" :value="old('birth_date', $patient->birth_date ?? '')"
        :max="today()->toDateString()" data-clock-max-days="0" required :readonly="$contactOnly ?? false" />
    @if($contactOnly ?? false)
        <input type="hidden" name="gender" value="{{ $patient->gender }}">
    @else
        <x-form-field name="gender" label="Gender" :value="old('gender', $patient->gender ?? '')"
            :options="['Female', 'Male', 'Other', 'Prefer not to say']" placeholder="Select gender" required />
        @if(!($hideBloodGroup ?? false))
            <x-form-field name="blood_group" label="Blood group" :value="old('blood_group', $patient->blood_group ?? '')"
                :options="['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']" placeholder="Unknown" :optional="$markOptional ?? false" />
        @endif
    @endif
    <x-form-field name="address" label="Home address" :value="old('address', $patient->address ?? '')"
        autocomplete="street-address" required />
    <x-form-field name="emergency_contact" label="Emergency contact" :value="old('emergency_contact', $patient->emergency_contact ?? '')"
        placeholder="Name and phone number" :optional="$markOptional ?? false" />
</div>
