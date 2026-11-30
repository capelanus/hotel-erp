@php $s = $size ?? 20; $c = $color ?? '#1E1407'; @endphp
@if($icon === 'mop')
<svg width="{{ $s }}" height="{{ $s }}" fill="none" viewBox="0 0 24 24" stroke="{{ $c }}" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/><path d="M12 3v9m0 0H3m9 0h9"/></svg>
@elseif($icon === 'towel')
<svg width="{{ $s }}" height="{{ $s }}" fill="none" viewBox="0 0 24 24" stroke="{{ $c }}" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h12M6 6v12a2 2 0 002 2h8a2 2 0 002-2V6M6 6a2 2 0 012-2h8a2 2 0 012 2"/></svg>
@elseif($icon === 'pillow')
<svg width="{{ $s }}" height="{{ $s }}" fill="none" viewBox="0 0 24 24" stroke="{{ $c }}" stroke-width="1.8"><rect x="3" y="7" width="18" height="10" rx="5"/><path d="M12 7v10M3 12h6M15 12h6"/></svg>
@elseif($icon === 'food')
<svg width="{{ $s }}" height="{{ $s }}" fill="none" viewBox="0 0 24 24" stroke="{{ $c }}" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/><circle cx="12" cy="12" r="9"/></svg>
@elseif($icon === 'taxi')
<svg width="{{ $s }}" height="{{ $s }}" fill="none" viewBox="0 0 24 24" stroke="{{ $c }}" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/></svg>
@elseif($icon === 'alarm')
<svg width="{{ $s }}" height="{{ $s }}" fill="none" viewBox="0 0 24 24" stroke="{{ $c }}" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
@elseif($icon === 'bell')
<svg width="{{ $s }}" height="{{ $s }}" fill="none" viewBox="0 0 24 24" stroke="{{ $c }}" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
@else
<svg width="{{ $s }}" height="{{ $s }}" fill="none" viewBox="0 0 24 24" stroke="{{ $c }}" stroke-width="1.8"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
@endif
