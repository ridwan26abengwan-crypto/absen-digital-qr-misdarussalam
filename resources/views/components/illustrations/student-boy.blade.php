@props(['class' => 'w-20 h-20'])
<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }}>
    <circle cx="60" cy="60" r="56" fill="#EAF5EF" stroke="#087F5B" stroke-opacity="0.2" stroke-width="2"/>
    <!-- Body / Seragam -->
    <path d="M30 104C30 85 43 75 60 75C77 75 90 85 90 104" fill="#FFFFFF" stroke="#17365D" stroke-width="2.5"/>
    <path d="M46 77L60 93L74 77" fill="#087F5B"/>
    <path d="M56 80L60 88L64 80" fill="#D6AD55"/>
    <!-- Neck & Face -->
    <rect x="53" y="65" width="14" height="14" rx="6" fill="#F2C7A5"/>
    <circle cx="60" cy="50" r="20" fill="#F6D2B5"/>
    <!-- Eyes & Smile -->
    <circle cx="52" cy="50" r="2.3" fill="#17365D"/>
    <circle cx="68" cy="50" r="2.3" fill="#17365D"/>
    <path d="M53 58C56 62 64 62 67 58" stroke="#17365D" stroke-width="2.2" stroke-linecap="round"/>
    <!-- Peci Hitam + Aksen Emas -->
    <path d="M39 40C39 27 48 21 60 21C72 21 81 27 81 40H39Z" fill="#17365D"/>
    <path d="M40 37H80" stroke="#D6AD55" stroke-width="2.2"/>
</svg>
