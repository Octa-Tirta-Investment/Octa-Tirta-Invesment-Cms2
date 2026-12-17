@php
  $heading = $tr($block['heading'] ?? null);
  $note = $tr($block['note'] ?? null);
@endphp

@if (filled($heading))
  <h4 class="text-sm font-semibold text-[var(--forest)] mb-3">{{ $heading }}</h4>
@endif
<ol class="text-[12px] text-gray-700 leading-relaxed pl-5 space-y-1.5 list-decimal">
  @foreach ($block['items'] ?? [] as $item)
    <li>{{ $tr($item) }}</li>
  @endforeach
</ol>
@if (filled($note))
  <p class="text-[11px] text-gray-500 mt-3 italic">{{ $note }}</p>
@endif
