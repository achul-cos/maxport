<x-app-layout>
    <x-slot:title>Business Profile</x-slot:title>

    <div>
        <h1 class="text-2xl font-extrabold text-ink">Business Profile</h1>
        <p class="mt-1 text-sm text-ink-muted">Enter your business details once. MAXPORT uses them to fill in the exporter section of every document.</p>
    </div>

    @if (session('success'))
        <p class="rounded-lg bg-success-50 px-4 py-3 text-sm font-medium text-success-700" role="status">{{ session('success') }}</p>
    @endif

    <x-card padding="p-6 sm:p-8">
        <form method="POST" action="{{ route('business.update') }}" class="grid gap-5 sm:grid-cols-2">
            @csrf
            @method('PUT')

            <div class="sm:col-span-2">
                <x-form.field name="business_name" label="Registered Business Name" label-variant="plain">
                    <x-text-input id="business_name" name="business_name" variant="outline" required maxlength="200"
                                  :value="old('business_name', $profile->business_name)" :invalid="$errors->has('business_name')" autocomplete="organization" />
                </x-form.field>
            </div>

            <div class="sm:col-span-2">
                <x-form.field name="business_address" label="Business Address" label-variant="plain">
                    <textarea id="business_address" name="business_address" rows="3" required maxlength="1000" class="field-outline"
                              placeholder="Street, building number, city, province, postal code, Indonesia">{{ old('business_address', $profile->business_address) }}</textarea>
                </x-form.field>
            </div>

            <x-form.field name="identity_type" label="Business ID Type" label-variant="plain">
                <select id="identity_type" name="identity_type" required class="field-outline">
                    <option value="">Select...</option>
                    @foreach (['NIB' => 'NIB (Business Identification Number)', 'NPWP' => 'NPWP (Taxpayer Identification Number)'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('identity_type', $profile->identity_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-form.field>

            <x-form.field name="identity_number" label="Business ID Number" label-variant="plain">
                <x-text-input id="identity_number" name="identity_number" variant="outline" required maxlength="16" inputmode="numeric"
                              placeholder="NIB: 13 digits. NPWP: 15 or 16 digits."
                              :value="old('identity_number', $profile->identity_number)" :invalid="$errors->has('identity_number')" />
            </x-form.field>

            <x-form.field name="contact_email" label="Contact Email" label-variant="plain">
                <x-text-input id="contact_email" name="contact_email" type="email" variant="outline" required maxlength="254"
                              :value="old('contact_email', $profile->contact_email)" :invalid="$errors->has('contact_email')" />
            </x-form.field>

            <x-form.field name="contact_phone" label="Phone Number" label-variant="plain">
                <x-text-input id="contact_phone" name="contact_phone" variant="outline" required maxlength="25" placeholder="+62..."
                              :value="old('contact_phone', $profile->contact_phone)" :invalid="$errors->has('contact_phone')" />
            </x-form.field>

            <div class="sm:col-span-2"><x-primary-button>Save Business Profile</x-primary-button></div>
        </form>
    </x-card>
</x-app-layout>
