@if ($errors->any())
    <div class="fl-notice fl-notice-error" role="alert" tabindex="-1" data-validation-errors>
        <div><strong>A few details need your attention.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><p>Your entries have been kept. Passwords and photos need to be entered again.</p></div>
    </div>
@endif
