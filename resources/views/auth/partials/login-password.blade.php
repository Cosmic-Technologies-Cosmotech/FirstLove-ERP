<div class="login-field">
    <label for="password">Password</label>
    <div class="login-password-wrap">
        <input id="password" type="password" name="password" required autocomplete="current-password"
            placeholder="Enter your password"
            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
            @error('password') aria-describedby="password-error" @enderror>
        <button class="login-password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false" hidden>Show</button>
    </div>
    @error('password')
        <p class="login-error" id="password-error" role="alert">{{ $message }}</p>
    @enderror
</div>
