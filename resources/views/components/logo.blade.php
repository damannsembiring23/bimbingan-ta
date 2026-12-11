@props(['class' => 'h-8 w-8'])
{{-- Logo kampus: toga di atas latar nila. Versi file ada di public/favicon.svg. --}}
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Logo {{ config('app.name') }}">
    <rect width="64" height="64" rx="16" fill="#3730a3"/>
    <path d="M32 18l20 9-20 9-20-9z" fill="#ffffff"/>
    <path d="M21 32v9c0 3.5 5 7 11 7s11-3.5 11-7v-9l-11 5z" fill="#ffffff" fill-opacity="0.85"/>
    <path d="M50 28v11" stroke="#f2b63d" stroke-width="2.6" stroke-linecap="round"/>
    <circle cx="50" cy="41" r="2.6" fill="#f2b63d"/>
</svg>
