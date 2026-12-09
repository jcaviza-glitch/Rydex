{{--
    Decorative tachometer: 0–12 (×1000 rpm) over a 270° sweep, with the 10–12 redline in brand red.
    The needle sweeps up once on page load (skipped when reduced motion is requested).
--}}
@props(['reading' => 8.6])
@php
    $cx = 200;
    $cy = 200;
    $point = fn (float $step, float $r): array => [
        round($cx + $r * cos(deg2rad(135 + $step * 22.5)), 2),
        round($cy + $r * sin(deg2rad(135 + $step * 22.5)), 2),
    ];
    [$ax, $ay] = $point(0, 172);
    [$bx, $by] = $point(10, 172);
    [$cx2, $cy2] = $point(12, 172);
    $needleAngle = 135 + $reading * 22.5;
@endphp
<svg viewBox="0 0 400 400" fill="none" {{ $attributes->class('tach') }} aria-hidden="true">
    {{-- Dial arc and redline zone --}}
    <path d="M{{ $ax }} {{ $ay }} A172 172 0 1 1 {{ $bx }} {{ $by }}" class="stroke-line" stroke-width="3" />
    <path d="M{{ $bx }} {{ $by }} A172 172 0 0 1 {{ $cx2 }} {{ $cy2 }}" class="stroke-red" stroke-width="6" />

    {{-- Ticks and numerals --}}
    @for ($i = 0; $i <= 24; $i++)
        @php
            $step = $i / 2;
            $major = $i % 2 === 0;
            [$x1, $y1] = $point($step, $major ? 146 : 156);
            [$x2, $y2] = $point($step, 166);
        @endphp
        <line x1="{{ $x1 }}" y1="{{ $y1 }}" x2="{{ $x2 }}" y2="{{ $y2 }}"
              @class(['stroke-red' => $step >= 10, 'stroke-muted/70' => $step < 10])
              stroke-width="{{ $major ? 3 : 1.5 }}" stroke-linecap="round" />
        @if ($major)
            @php([$tx, $ty] = $point($step, 122))
            <text x="{{ $tx }}" y="{{ $ty }}" text-anchor="middle" dominant-baseline="central"
                  @class(['font-display text-[22px] font-semibold', 'fill-red-soft' => $step >= 10, 'fill-muted' => $step < 10])>{{ $step }}</text>
        @endif
    @endfor

    <text x="200" y="262" text-anchor="middle" class="fill-muted font-display text-[13px] font-semibold tracking-[0.2em]">×1000 RPM</text>

    {{-- Needle --}}
    <g class="tach-needle" style="--needle: {{ $needleAngle }}deg; transform-origin: 200px 200px">
        <line x1="200" y1="200" x2="352" y2="200" class="stroke-red-soft" stroke-width="3" stroke-linecap="round" />
    </g>
    <circle cx="200" cy="200" r="13" class="fill-surface stroke-line" stroke-width="2" />
    <circle cx="200" cy="200" r="4" class="fill-red" />
</svg>
