@php
  $heading = $tr($block['heading'] ?? null);
  $aspect = $tr($block['aspect_label'] ?? null);
  $columns = array_values($block['columns'] ?? []);
  $groups = $block['groups'] ?? [];
  $colspan = 1 + max(1, count($columns));
@endphp

<div class="porto-card animate-on-scroll overflow-hidden">
  <div class="p-4 md:p-5">
    @if (filled($heading))
      <h4 class="text-sm font-semibold text-[var(--forest)] mb-3">{{ $heading }}</h4>
    @endif
    <div class="overflow-x-auto">
      <table class="w-full table-porto text-center">
        <thead>
          <tr>
            <th>{{ $aspect }}</th>
            @foreach ($columns as $column)
              <th>{{ $column }}</th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @foreach ($groups as $group)
            <tr class="bg-gray-50">
              <td colspan="{{ $colspan }}" class="font-semibold text-left !bg-white">
                {{ $tr($group['title'] ?? null) }}</td>
            </tr>
            @foreach ($group['rows'] ?? [] as $row)
              <tr>
                <td class="text-left pl-4">{{ $tr($row['label'] ?? null) }}</td>
                @foreach ($columns as $ci => $column)
                  <td>{{ $tr($row['values'][$ci] ?? '') }}</td>
                @endforeach
              </tr>
            @endforeach
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</div>
