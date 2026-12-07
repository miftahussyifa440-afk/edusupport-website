<svg class="maskot" viewBox="0 0 440 440" role="img" aria-label="Maskot EduSupport: ayam jago bertopi wisuda yang melambaikan sayap">
  <defs>
    <linearGradient id="mk-badan" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#F58A3C"/><stop offset="1" stop-color="#E25F14"/></linearGradient>
    <linearGradient id="mk-sayap" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#E86A1E"/><stop offset="1" stop-color="#C94E0B"/></linearGradient>
    <linearGradient id="mk-topi" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1B3D57"/><stop offset="1" stop-color="#0B2230"/></linearGradient>
  </defs>

  <!-- latar -->
  <circle class="mk-latar" cx="220" cy="235" r="185" fill="#E3F2FB"/>
  <circle class="mk-latar2" cx="355" cy="95" r="62" fill="#FDE7D6"/>

  <!-- buku-buku di belakang -->
  <g class="mk-tumpuk">
    <rect x="48" y="370" width="118" height="26" rx="4" fill="#1D6FA3"/><rect x="48" y="370" width="14" height="26" fill="#155A86"/>
    <rect x="58" y="344" width="104" height="26" rx="4" fill="#F5B95C"/><rect x="58" y="344" width="14" height="26" fill="#DE9A35"/>
    <rect x="52" y="318" width="110" height="26" rx="4" fill="#7CC4EA"/><rect x="52" y="318" width="14" height="26" fill="#5AAAD6"/>
    <rect x="84" y="326" width="60" height="4" rx="2" fill="#fff" opacity=".7"/><rect x="90" y="352" width="50" height="4" rx="2" fill="#fff" opacity=".7"/>
  </g>
  <g class="mk-buku1">
    <rect x="335" y="250" width="62" height="86" rx="6" fill="#7CC4EA"/><rect x="335" y="250" width="10" height="86" rx="3" fill="#5AAAD6"/>
    <rect x="352" y="268" width="34" height="5" rx="2.5" fill="#fff"/><rect x="352" y="279" width="24" height="5" rx="2.5" fill="#fff" opacity=".8"/>
  </g>
  <g class="mk-buku2">
    <path d="M70 150 C88 140 108 140 124 150 L124 198 C108 188 88 188 70 198Z" fill="#fff" stroke="#1D6FA3" stroke-width="3" stroke-linejoin="round"/>
    <path d="M124 150 C140 140 160 140 178 150 L178 198 C160 188 140 188 124 198Z" fill="#fff" stroke="#1D6FA3" stroke-width="3" stroke-linejoin="round"/>
    <path d="M82 160 H112 M82 170 H112 M82 180 H104 M136 160 H166 M136 170 H166 M136 180 H158" stroke="#9FCDE8" stroke-width="3" stroke-linecap="round"/>
  </g>
  <g class="mk-bintang">
    <path d="M395 190 l5 12 12 5 -12 5 -5 12 -5 -12 -12 -5 12 -5z" fill="#F5B95C"/>
    <path d="M60 255 l4 9 9 4 -9 4 -4 9 -4 -9 -9 -4 9 -4z" fill="#EE6A1F"/>
    <path d="M190 70 l3 7 7 3 -7 3 -3 7 -3 -7 -7 -3 7 -3z" fill="#7CC4EA"/>
  </g>

  <!-- balon sapaan -->
  <g class="mk-sapa">
    <path d="M318 40 H408 a14 14 0 0 1 14 14 V82 a14 14 0 0 1 -14 14 H352 L336 110 L338 96 H318 a14 14 0 0 1 -14 -14 V54 a14 14 0 0 1 14 -14Z" fill="#fff" stroke="#E3E8EC" stroke-width="2"/>
    <text x="363" y="75" text-anchor="middle" font-family="Plus Jakarta Sans, system-ui, sans-serif" font-weight="800" font-size="19" fill="#1D6FA3">Halo! 👋</text>
  </g>

  <!-- ayam jago -->
  <g class="mk-ayam">
    <ellipse cx="228" cy="408" rx="80" ry="10" fill="#0F1F2A" opacity=".08"/>
    <!-- ekor -->
    <g class="mk-ekor">
      <path d="M182 300 C128 282 104 222 122 166 C138 218 164 250 196 268Z" fill="#1D6FA3"/>
      <path d="M180 306 C116 302 84 252 92 200 C112 246 142 276 188 286Z" fill="#7CC4EA"/>
      <path d="M182 314 C128 326 96 296 86 258 C116 288 146 302 188 302Z" fill="#0F4C75"/>
    </g>
    <!-- kaki -->
    <g stroke="#F2A200" stroke-width="7" stroke-linecap="round" fill="none">
      <path d="M208 368 V404 M208 404 L194 408 M208 404 L222 408"/>
      <path d="M248 368 V404 M248 404 L234 408 M248 404 L262 408"/>
    </g>
    <!-- badan -->
    <path d="M160 300 C160 245 205 215 250 225 C300 235 312 290 297 330 C282 370 242 385 207 378 C177 372 160 340 160 300Z" fill="url(#mk-badan)"/>
    <ellipse cx="258" cy="314" rx="36" ry="48" fill="#F8C77A"/>
    <path d="M240 290 q8 6 16 0 M246 312 q8 6 16 0 M240 334 q8 6 16 0" stroke="#F0A64A" stroke-width="3" fill="none" stroke-linecap="round"/>
    <!-- sayap kiri memeluk buku -->
    <g>
      <rect x="150" y="300" width="46" height="60" rx="5" fill="#1D6FA3" transform="rotate(-14 173 330)"/>
      <rect x="157" y="304" width="34" height="5" rx="2.5" fill="#fff" transform="rotate(-14 173 330)"/>
      <path d="M176 288 C152 300 152 340 178 354 C200 364 220 348 214 322 C209 300 194 284 176 288Z" fill="url(#mk-sayap)"/>
    </g>
    <!-- sayap kanan melambai -->
    <g class="mk-lambai">
      <path d="M288 272 C312 242 336 206 350 172 C360 194 356 214 348 228 C364 222 370 234 361 247 C346 264 320 282 300 292Z" fill="url(#mk-sayap)"/>
      <path d="M336 208 l14 -6 M344 226 l14 -2" stroke="#B4430A" stroke-width="3" stroke-linecap="round"/>
    </g>
    <!-- leher & kepala -->
    <ellipse cx="252" cy="230" rx="42" ry="30" fill="#F07A2C"/>
    <g class="mk-kepala">
      <circle cx="252" cy="186" r="50" fill="url(#mk-badan)"/>
      <circle cx="224" cy="206" r="8" fill="#F59AA0" opacity=".75"/><circle cx="282" cy="206" r="8" fill="#F59AA0" opacity=".75"/>
      <g class="mk-mata">
        <circle cx="236" cy="188" r="11" fill="#fff"/><circle cx="238" cy="189" r="6.5" fill="#0B2230"/><circle cx="240" cy="186" r="2.2" fill="#fff"/>
        <circle cx="270" cy="188" r="11" fill="#fff"/><circle cx="272" cy="189" r="6.5" fill="#0B2230"/><circle cx="274" cy="186" r="2.2" fill="#fff"/>
      </g>
      <path d="M241 202 L267 202 L254 220Z" fill="#F5B400"/><path d="M245 210 L263 210 L254 220Z" fill="#E29A00"/>
      <path d="M249 219 C243 234 251 242 255 233 C261 242 269 230 260 219Z" fill="#E23B3B"/>
      <path class="mk-jengger" d="M226 128 C218 106 234 96 242 110 C244 88 266 86 266 106 C276 92 294 100 284 122 C276 130 236 134 226 128Z" fill="#E23B3B"/>
      <!-- topi wisuda -->
      <path d="M214 146 V166 C236 178 270 178 292 166 V146Z" fill="url(#mk-topi)"/>
      <path d="M190 140 L253 116 L316 140 L253 164Z" fill="#163A52"/>
      <path d="M190 140 L253 164 L316 140 L316 144 L253 168 L190 144Z" fill="#0B2230"/>
      <circle cx="253" cy="140" r="4.5" fill="#F5B95C"/>
      <g class="mk-rumbai">
        <path d="M253 140 Q285 136 304 142 V176" stroke="#F5B95C" stroke-width="3" fill="none" stroke-linecap="round"/>
        <path d="M298 174 h12 l3 18 h-18z" fill="#EE6A1F"/>
      </g>
    </g>
  </g>
</svg>
