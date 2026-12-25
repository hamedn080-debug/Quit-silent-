{{-- Five equal steps in one colour: green and red would push people towards one side. --}}
<fieldset class="scale {{ $errors->has($key) ? 'bad' : '' }}">
    <legend>{{ $text }}</legend>
    <div class="steps">
        @foreach ([1, 2, 3, 4, 5] as $value)
            <label>
                <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked((string) old($key) === (string) $value) required aria-label="{{ $value }}{{ $value === 1 ? '، '.$low : ($value === 5 ? '، '.$high : '') }}">
                <span aria-hidden="true">{{ $value }}</span>
            </label>
        @endforeach
    </div>
    <div class="ends" aria-hidden="true"><span>{{ $low }}</span><span>{{ $high }}</span></div>
    @if ($errors->has($key))
        <p class="error">{{ $errors->first($key) }}</p>
    @endif
</fieldset>
