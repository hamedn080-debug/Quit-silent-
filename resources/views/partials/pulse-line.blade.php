{{-- Twelve weeks from right to left. A beat for every answered week. It shows only THAT a week was answered, never how. --}}
<figure class="line">
    <svg viewBox="0 0 360 74" role="img" aria-label="أجبت عن {{ count($answered) }} من أسابيع الدراسة، ونحن في الأسبوع {{ $current }} من {{ $weeks }}">
        @foreach (range(1, $weeks) as $week)
            <g transform="translate({{ ($weeks - $week) * 30 }} 0)" class="{{ in_array($week, $answered, true) ? 'beat' : ($week < $current ? 'missed' : 'ahead') }}">
                @if (in_array($week, $answered, true))
                    <path d="M0 32h8l3-7 5-21 5 42 4-14h5"/>
                @else
                    <path d="M0 32h30"/>
                @endif
                @if ($week === $current)
                    <circle cx="15" cy="32" r="{{ in_array($week, $answered, true) ? 0 : 6 }}"/>
                    <rect x="2" y="54" width="26" height="20" rx="4"/>
                @endif
                <text x="15" y="69" class="{{ $week === $current ? 'now' : '' }}">{{ $week }}</text>
            </g>
        @endforeach
    </svg>
</figure>
