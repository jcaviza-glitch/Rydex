@props(['amount' => 0])
<span {{ $attributes->class('num whitespace-nowrap') }}>{{ \App\Support\Money::format($amount) }}</span>
