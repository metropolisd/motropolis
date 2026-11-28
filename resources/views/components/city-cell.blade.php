@props(['row', 'column', 'destination' => null])

@php
    $position = "Rij {$row}, Kolom {$column}";
@endphp

<button
    type="button"
    data-city-cell
    data-row="{{ $row }}"
    data-col="{{ $column }}"
    aria-pressed="false"
    aria-label="{{ $position }}: {{ $destination['name'] ?? 'Leeg' }}"
    @class([
        'group relative flex aspect-[4/3] cursor-pointer items-center justify-center rounded-md border p-2 text-center text-sm transition',
        'hover:border-sky-500 hover:shadow-md',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600',
        'aria-pressed:border-sky-600 aria-pressed:ring-2 aria-pressed:ring-sky-600',
        'border-slate-300 bg-slate-50 text-slate-400 aria-pressed:bg-sky-50 aria-pressed:text-sky-700' => ! $destination,
        'border-slate-400 font-medium text-slate-900' => $destination,
    ])
    @if ($destination)
        style="background-color: {{ $destination['color'] }};"
    @endif
>
    <span data-city-cell-label>{{ $destination['name'] ?? 'Leeg' }}</span>

    <span
        data-city-cell-tooltip
        role="tooltip"
        class="pointer-events-none absolute top-2 left-1/2 -translate-x-1/2 whitespace-nowrap rounded bg-slate-900 px-2 py-1 text-xs font-normal text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
    >
        {{ $position }}
    </span>
</button>
