{{-- Brand mark: a bold X on a signal-yellow tile. Size it with a class, e.g. class="size-10". --}}
<svg {{ $attributes->merge(['class' => '']) }} viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ config('app.name') }}">
    <rect width="40" height="40" rx="6" fill="#F5B700"/>
    <path d="M11 11L29 29M29 11L11 29" stroke="#14171A" stroke-width="5" stroke-linecap="square"/>
</svg>
