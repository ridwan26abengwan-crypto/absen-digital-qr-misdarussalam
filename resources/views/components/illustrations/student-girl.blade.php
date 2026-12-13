@props(['class' => 'w-20 h-20'])
<svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }}>
    <circle cx="60" cy="60" r="56" fill="#EAF5EF" stroke="#087F5B" stroke-opacity="0.2" stroke-width="2"/>
    <!-- Jilbab Outer -->
    <path d="M33 56C33 31 45 20 60 20C75 20 87 31 87 56L93 96C80 105 40 105 27 96L33 56Z" fill="#FFFFFF" stroke="#087F5B" stroke-width="2.2"/>
    <!-- Jilbab Inner Trim -->
    <path d="M39 50C39 36 48 27 60 27C72 27 81 36 81 50C81 66 72 78 60 78C48 78 39 66 39 50Z" fill="#087F5B"/>
    <!-- Face -->
    <circle cx="60" cy="51" r="17" fill="#F7D5BA"/>
    <!-- Eyes & Smile -->
    <circle cx="53.5" cy="50" r="2.2" fill="#17365D"/>
    <circle cx="66.5" cy="50" r="2.2" fill="#17365D"/>
    <circle cx="49" cy="55" r="2.4" fill="#F29B9B" fill-opacity="0.5"/>
    <circle cx="71" cy="55" r="2.4" fill="#F29B9B" fill-opacity="0.5"/>
    <path d="M54 57C57 60.5 63 60.5 66 57" stroke="#17365D" stroke-width="2" stroke-linecap="round"/>
    <!-- Pin Emas -->
    <circle cx="60" cy="79" r="3" fill="#D6AD55"/>
</svg>
