{{--
    Head-shaped framing guide over a 3:4 camera preview: dashed outline, everything outside blurred.
    Purely visual — face detection and the saved snapshot read the untouched video frame.

    `found` is an optional Alpine expression; the outline turns green while it is true.
--}}
@props(['found' => 'false'])

@php
    $head = 'M150 55 C204 55 237 95 237 156 C237 164 237 170 236.5 176 C244 173 248 180 246.5 192 C245 207 239 217 232 218 '
        .'C224 257 207 286 187 303 L190 333 C170 346 130 346 110 333 L113 303 C93 286 76 257 68 218 '
        .'C61 217 55 207 53.5 192 C52 180 56 173 63.5 176 C63 170 63 164 63 156 C63 95 96 55 150 55 Z';

    // Opaque everywhere except the head, so the blur layer has a head-shaped hole.
    $mask = 'url("data:image/svg+xml,'.rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 400" preserveAspectRatio="none">'
        .'<path fill="#000" fill-rule="evenodd" d="M0 0H300V400H0Z '.$head.'"/></svg>'
    ).'")';
@endphp

<div aria-hidden="true" class="pointer-events-none absolute inset-0">
    <div class="absolute inset-0 bg-slate-950/35"
        style="-webkit-backdrop-filter: blur(12px); backdrop-filter: blur(12px); -webkit-mask-image: {{ $mask }}; mask-image: {{ $mask }}; -webkit-mask-size: 100% 100%; mask-size: 100% 100%;"></div>
    <svg viewBox="0 0 300 400" preserveAspectRatio="none" class="absolute inset-0 size-full">
        <path d="{{ $head }}" fill="none" stroke-width="3" stroke-dasharray="10 8" stroke-linecap="round"
            class="stroke-white/90 transition-colors" :class="({{ $found }}) && '!stroke-emerald-400'" />
    </svg>
</div>
