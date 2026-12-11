{{-- Brand mark: a bold X on a green tile. Size it with a class, e.g. class="size-10". --}}
<svg {{ $attributes->merge(['class' => '']) }} viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ config('app.name') }}">
    <rect width="40" height="40" rx="10" fill="#3DB577"/>
    <path d="M12 12L28 28M28 12L12 28" stroke="#0E2B21" stroke-width="5" stroke-linecap="round"/>
</svg>
