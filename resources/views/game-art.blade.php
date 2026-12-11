<svg viewBox="0 0 380 180" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <linearGradient id="edge-{{ $slug }}" x2="1" y2="1"><stop stop-color="white"/><stop offset=".5" stop-color="currentColor"/><stop offset="1" stop-color="#103c43"/></linearGradient>
        <pattern id="mesh-{{ $slug }}" width="30" height="30" patternUnits="userSpaceOnUse"><path d="M0 30V0H30" fill="none" stroke="currentColor" opacity=".19"/></pattern>
    </defs>
    <rect width="380" height="180" fill="url(#mesh-{{ $slug }})"/>
    @if($slug==='catch')
        @foreach([[70,22,38,-30],[131,67,46,24],[180,5,65,-15],[253,64,34,28],[298,18,24,10]] as [$x,$y,$size,$angle])
            <image href="/coin.svg" x="{{ $x }}" y="{{ $y }}" width="{{ $size }}" height="{{ $size }}" transform="rotate({{ $angle }} {{ $x }} {{ $y }})"/>
        @endforeach
        <path d="M121 112Q184 130 259 112L237 158Q189 172 143 158Z" fill="url(#edge-catch)"/>
        <ellipse cx="190" cy="112" rx="69" ry="13" stroke="currentColor" stroke-width="5" fill="#3f200b"/>
        <path d="M146 138Q190 150 235 138" stroke="#623806" stroke-width="6" fill="none"/>
    @elseif($slug==='memory')
        @foreach([[-24,86,41],[23,215,36],[-3,149,19]] as [$angle,$x,$y])
        <g transform="translate({{ $x }} {{ $y }}) rotate({{ $angle }} 44 62)">
            <rect width="88" height="122" rx="13" y="6" fill="#107a63"/>
            <rect width="88" height="122" rx="13" fill="url(#edge-memory)"/>
            <rect x="5" y="5" width="78" height="112" rx="10" fill="#0d332e"/>
            @if($loop->last)<image href="/zoro.svg" x="21" y="38" width="46" height="46"/>@else<path d="M44 27L69 61 44 95 19 61Z" fill="url(#edge-memory)"/>@endif
        </g>
        @endforeach
    @else
        <path d="M0 165L110 144H260L380 166M20 85H137M50 105H116M83 63H174" stroke="currentColor" stroke-width="2" opacity=".65" fill="none"/>
        <g transform="translate(151 28) rotate(11 34 40)">
            <path d="M27 65L12 96H-14M40 70L69 82V108M18 42L-8 61M54 38L68 54 88 33" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="13"/>
            <rect x="14" y="32" width="44" height="46" rx="12" fill="url(#edge-runner)"/>
            <rect x="8" y="-7" width="64" height="46" rx="18" fill="url(#edge-runner)"/>
            <rect x="26" y="5" width="48" height="23" rx="11" fill="#052037"/>
            <path d="M49 13H65" stroke="white" stroke-width="4" stroke-linecap="round"/>
        </g>
        <image href="/coin.svg" x="268" y="38" width="36" height="36"/>
        <path d="M250 149V111H277V153" fill="url(#edge-runner)"/>
    @endif
</svg>