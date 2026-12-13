@props(['class' => 'w-full max-w-md'])
<svg viewBox="0 0 460 320" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }}>
    <!-- Soft Arch Backdrop -->
    <path d="M40 285V145C40 68 125 22 230 22C335 22 420 68 420 145V285H40Z" fill="#FFFFFF" fill-opacity="0.08" stroke="#D6AD55" stroke-opacity="0.35" stroke-width="1.5"/>
    <!-- Digital Attendance Board -->
    <rect x="235" y="64" width="145" height="106" rx="14" fill="#FFFFFF" fill-opacity="0.14" stroke="#D6AD55" stroke-opacity="0.5" stroke-width="1.5"/>
    <rect x="252" y="82" width="44" height="44" rx="8" fill="#FFFFFF"/>
    <!-- Mini QR Graphic inside Board -->
    <rect x="258" y="88" width="12" height="12" rx="2" fill="#17365D"/>
    <rect x="278" y="88" width="12" height="12" rx="2" fill="#17365D"/>
    <rect x="258" y="108" width="12" height="12" rx="2" fill="#17365D"/>
    <rect x="274" y="104" width="8" height="8" rx="1.5" fill="#087F5B"/>
    <rect x="284" y="114" width="6" height="6" rx="1" fill="#D6AD55"/>
    <rect x="308" y="86" width="56" height="8" rx="4" fill="#FFFFFF" fill-opacity="0.85"/>
    <rect x="308" y="102" width="42" height="6" rx="3" fill="#D6AD55"/>
    <rect x="308" y="116" width="48" height="6" rx="3" fill="#EAF5EF" fill-opacity="0.6"/>
    <rect x="252" y="138" width="112" height="18" rx="9" fill="#087F5B"/>
    <text x="308" y="150" text-anchor="middle" fill="#FFFFFF" font-size="9" font-weight="700" font-family="sans-serif">ABSENSI HADIR ✓</text>

    <!-- Madrasah Teacher (Left-Center) -->
    <path d="M98 285C98 226 124 198 164 198C204 198 230 226 230 285H98Z" fill="#087F5B"/>
    <path d="M145 200L164 236L183 200" fill="#FFFFFF"/>
    <circle cx="164" cy="154" r="30" fill="#F5CFAF"/>
    <!-- Teacher Peci -->
    <path d="M134 140C134 121 146 113 164 113C182 113 194 121 194 140H134Z" fill="#102642"/>
    <path d="M135 136H193" stroke="#D6AD55" stroke-width="2.5"/>
    <circle cx="154" cy="154" r="3" fill="#17365D"/>
    <circle cx="174" cy="154" r="3" fill="#17365D"/>
    <path d="M154 166C158 171 170 171 174 166" stroke="#17365D" stroke-width="2.5" stroke-linecap="round"/>
    <!-- Teacher Book / Tablet -->
    <rect x="176" y="218" width="44" height="32" rx="6" fill="#D6AD55"/>
    <rect x="181" y="223" width="34" height="22" rx="3" fill="#FFFFFF"/>

    <!-- Male MI Student (Peci) -->
    <path d="M226 285C226 244 244 224 270 224C296 224 314 244 314 285H226Z" fill="#FFFFFF"/>
    <path d="M256 226L270 248L284 226" fill="#087F5B"/>
    <circle cx="270" cy="196" r="22" fill="#F7D5BA"/>
    <path d="M248 186C248 173 257 167 270 167C283 167 292 173 292 186H248Z" fill="#17365D"/>
    <path d="M249 183H291" stroke="#D6AD55" stroke-width="2"/>
    <circle cx="263" cy="196" r="2.5" fill="#17365D"/>
    <circle cx="277" cy="196" r="2.5" fill="#17365D"/>
    <path d="M263 205C266 208 274 208 277 205" stroke="#17365D" stroke-width="2" stroke-linecap="round"/>

    <!-- Female MI Student (Jilbab) -->
    <path d="M322 200C322 178 335 167 352 167C369 167 382 178 382 200L392 285H312L322 200Z" fill="#FFFFFF"/>
    <path d="M332 198C332 184 341 176 352 176C363 176 372 184 372 198C372 214 363 224 352 224C341 224 332 214 332 198Z" fill="#087F5B"/>
    <circle cx="352" cy="198" r="17" fill="#F7D5BA"/>
    <circle cx="346" cy="197" r="2.3" fill="#17365D"/>
    <circle cx="358" cy="197" r="2.3" fill="#17365D"/>
    <path d="M346 205C349 208 355 208 358 205" stroke="#17365D" stroke-width="2" stroke-linecap="round"/>
    <circle cx="352" cy="226" r="3" fill="#D6AD55"/>

    <!-- Ground Line -->
    <path d="M28 285H432" stroke="#D6AD55" stroke-opacity="0.55" stroke-width="2" stroke-linecap="round"/>
</svg>
