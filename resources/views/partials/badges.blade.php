@php $typeColor = $log->typeColor(); @endphp
<span class="cl-badge" style="color:{{ $typeColor }};background:{{ $typeColor }}14;border-color:{{ $typeColor }}40;">
    <span class="cl-badge-dot"></span>{{ $log->typeLabel() }}
</span>
@if($showSource ?? true)
    @php $sourceColor = $log->isAgent() ? '#9333ea' : '#64748b'; @endphp
    <span class="cl-badge" style="color:{{ $sourceColor }};background:{{ $sourceColor }}14;border-color:{{ $sourceColor }}40;">
        @if($log->isAgent())
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 8V4M9 14h.01M15 14h.01"/></svg>
        @else
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
        @endif
        {{ $log->sourceLabel() }}
    </span>
@endif
