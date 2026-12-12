<div class="fl-page-heading">
    <div><p class="db-eyebrow"><span></span> PEOPLE AT THE HEART</p><h1>Welcome someone new.</h1><p>Every name is a person. Give them a place in our church family.</p></div>
    <a class="fl-back-link" href="{{ route($memberFormIsAdmin ? 'member.index' : 'members.index') }}">← Back to members</a>
</div>
@include('partials.form-errors')
@if($memberFormIsAdmin && $bacentas->isEmpty())
    <div class="fl-notice fl-notice-info"><div><strong>Start with a Bacenta.</strong><p>Each member belongs to a Bacenta. <a href="{{ route('bacenta.index') }}#entry-form">Create one first →</a></p></div></div>
@endif
<form class="fl-member-layout" action="{{ route($memberFormIsAdmin ? 'member.store' : 'members.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="fl-form-sections">
        <section class="fl-form-card" id="personal-details" aria-labelledby="personal-title">
            <div class="fl-section-heading"><span class="fl-section-number">01</span><div><h2 id="personal-title">The person behind the name</h2><p>Start with the essentials. Fields marked * are required.</p></div><x-dashboard-icon name="members"/></div>
            <div class="fl-fields fl-fields-three">
                <x-form-input name="first_name" label="First name" required maxlength="255" autocomplete="given-name" placeholder="First name"/>
                <x-form-input name="middle_name" label="Middle name" maxlength="255" autocomplete="additional-name" placeholder="Middle name"/>
                <x-form-input name="last_name" label="Last name" required maxlength="255" autocomplete="family-name" placeholder="Last name"/>
            </div>
            <div class="fl-fields">
                <x-form-input name="dob" label="Date of birth" type="date" :max="now()->subDay()->toDateString()" autocomplete="bday" hint="Helps us celebrate their birthday."/>
                <x-form-input name="school" label="School or college" maxlength="255" placeholder="School or college name"/>
            </div>
        </section>
        <section class="fl-form-card" id="contact-details" aria-labelledby="contact-title">
            <div class="fl-section-heading"><span class="fl-section-number">02</span><div><h2 id="contact-title">Stay connected</h2><p>A simple call can make someone feel at home.</p></div><x-dashboard-icon name="heart"/></div>
            <div class="fl-fields">
                <x-form-input name="phone" label="Phone number" type="tel" required maxlength="255" autocomplete="tel" placeholder="e.g. +255 700 000 000" hint="Include the country code where possible."/>
                <x-form-input name="whatsapp" label="WhatsApp number" type="tel" maxlength="255" placeholder="If different from their phone number"/>
            </div>
            <x-form-field name="address" label="Home address">
                <textarea id="address" name="address" rows="3" maxlength="1000" autocomplete="street-address" placeholder="Area, street, or a useful landmark">{{ old('address') }}</textarea>
            </x-form-field>
        </section>
        <section class="fl-form-card" id="church-details" aria-labelledby="church-title">
            <div class="fl-section-heading"><span class="fl-section-number">03</span><div><h2 id="church-title">A place in the family</h2><p>Connect this member to a Bacenta and a Sonta.</p></div><x-dashboard-icon name="groups"/></div>
            <div class="fl-fields">
                @if($memberFormIsAdmin)
                    <x-form-field name="bacenta_id" label="Bacenta" required>
                        <select id="bacenta_id" name="bacenta_id" required><option value="">Choose a Bacenta</option>@foreach($bacentas as $group)<option value="{{ $group->id }}" @selected((string) old('bacenta_id') === (string) $group->id)>{{ $group->bacenta_name }}</option>@endforeach</select>
                    </x-form-field>
                @else
                    <div class="fl-field"><label>Bacenta</label><div class="fl-assigned"><x-dashboard-icon name="groups"/>{{ $bacenta->bacenta_name }}</div><input type="hidden" name="bacenta_id" value="{{ $bacenta->id }}"><p class="fl-field-hint">This member will join your Bacenta.</p></div>
                @endif
                <x-form-field name="ministry" label="Sonta">
                    <select id="ministry" name="ministry"><option value="">No Sonta assigned yet</option>@foreach($ministries as $ministry)<option value="{{ $ministry->id }}" @selected((string) old('ministry') === (string) $ministry->id)>{{ $ministry->name }}</option>@endforeach</select>
                </x-form-field>
            </div>
            <div class="fl-fields">
                <x-form-input name="joined_at" label="Date joined" type="date" :max="now()->toDateString()"/>
                <x-form-input name="last_visited_at" label="Last visit" type="date" :max="now()->toDateString()"/>
            </div>
            <div class="fl-toggle-list">
                <x-form-toggle name="speaks_in_tongues" label="Speaks in tongues" description="Record their Holy Spirit baptism status."/>
                <x-form-toggle name="baptized" label="Water baptized" description="Has completed water baptism."/>
                <x-form-toggle name="nbs_certified" label="NBS certified" description="Has completed the NBS programme."/>
            </div>
        </section>

    </div>
    <aside class="fl-member-sidebar">
        <section class="fl-photo-card"><p class="db-eyebrow">A FAMILIAR FACE</p><h2>Member photo</h2><div class="fl-photo-preview" data-photo-container><x-dashboard-icon name="members"/><img alt="Selected member photo preview" data-photo-preview hidden></div><x-photo-guidance/><label class="db-button db-button-secondary fl-file-label" for="profile_picture">Choose a photo</label><input class="fl-file-input" type="file" name="profile_picture" id="profile_picture" accept="image/*" data-photo-input aria-describedby="photo-hint photo-feedback"><p>Optional. You can add a photo later.</p><p id="photo-feedback" data-photo-feedback aria-live="polite"></p>@error('profile_picture')<p class="fl-field-error" role="alert">{{ $message }}</p>@enderror<button type="button" class="db-text-link photo-clear" data-clear-photo hidden>Clear selection</button></section>
        <section class="fl-note-card"><x-dashboard-icon name="heart"/><h3>A good start matters.</h3><p>A phone number and Bacenta help us follow up, build connections, and care for every member.</p><nav aria-label="Form sections"><a href="#personal-details"><span>01</span>Personal details</a><a href="#contact-details"><span>02</span>Contact details</a><a href="#church-details"><span>03</span>Church family</a></nav></section>
    </aside>
    <div class="fl-form-actions"><p>Ready to welcome them into the family?</p><a class="db-button db-button-secondary" href="{{ route($memberFormIsAdmin ? 'member.index' : 'members.index') }}">Cancel</a><button class="db-button db-button-primary" type="submit"><x-dashboard-icon name="plus"/>Save member</button></div>
</form>
