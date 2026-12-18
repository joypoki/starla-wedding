{{-- resources/views/components/navigation-item.blade.php --}}
@props([
    'label',
    'icon',
    'route',
    'active' => false,
    'available' => true,
])

@php
    // Determine if the named route exists to avoid broken links.
    $hasRoute = $available && Route::has($route);
@endphp

@if($available && $hasRoute)
    <a href="{{ route($route) }}"
       class="flex items-center gap-2 px-3 py-2 rounded-md text-[#3B302A] hover:bg-[#EAE2D7] {{ $active ? 'bg-[#C8A96B]' : '' }}">
        <!-- Placeholder icon; replace with proper SVG if available -->
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        <span>{{ $label }}</span>
    </a>
@else
    <div class="nav-item opacity-50 cursor-not-allowed flex items-center gap-2 px-3 py-2 rounded-md">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        <span>{{ $label }}</span>
    </div>
@endif
