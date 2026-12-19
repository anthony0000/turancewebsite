<div class="sp-row">
    <div class="field">
        <label for="sp-{{ $prefix }}-views">Max opens</label>
        <input id="sp-{{ $prefix }}-views" type="number" name="max_views" value="{{ old('max_views', 10) }}" min="1" max="100000" required inputmode="numeric">
    </div>
    <div class="field">
        <label for="sp-{{ $prefix }}-expires">Expires</label>
        <input id="sp-{{ $prefix }}-expires" type="datetime-local" name="expires_at" value="{{ old('expires_at', $defaultExpiry) }}" min="{{ $minExpiry }}" required>
    </div>
</div>
<div>
    <div class="sp-presets" aria-label="Expiry presets">
        @foreach ($expiryPresets as $label => $value)
            <button type="button" data-sp-preset="{{ $value }}" data-sp-target="sp-{{ $prefix }}-expires" aria-pressed="{{ ! old('expires_at') && $value === $defaultExpiry ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>
    <p class="sp-field-hint">Every page load counts as an open, refreshes included. Times are in {{ $timezone }}.</p>
</div>
