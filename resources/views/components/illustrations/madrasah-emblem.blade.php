@props(['class' => 'w-11 h-11'])
<svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }}>
    <circle cx="32" cy="32" r="30" fill="#17365D"/>
    <circle cx="32" cy="32" r="27" stroke="#D6AD55" stroke-width="1.5" stroke-dasharray="3 2"/>
    <path d="M32 9L38 24L53 30L38 36L32 51L26 36L11 30L26 24L32 9Z" fill="#087F5B" stroke="#D6AD55" stroke-width="1.4"/>
    <path d="M21 26C25 24 29 24.8 32 27.5C35 24.8 39 24 43 26V39C39 37.4 35 38 32 40.5C29 38 25 37.4 21 39V26Z" fill="#FFFFFF"/>
    <path d="M32 27.5V40.5" stroke="#17365D" stroke-width="1.5"/>
    <circle cx="32" cy="18.5" r="2.2" fill="#D6AD55"/>
</svg>
