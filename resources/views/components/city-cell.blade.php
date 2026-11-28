@props(['row', 'column', 'destination' => null])

<div
    data-city-cell
    data-row="{{ $row }}"
    data-col="{{ $column }}"
    @class([
        'flex aspect-[4/3] items-center justify-center rounded-md border p-2 text-center text-sm',
        'border-slate-300 bg-slate-50 text-slate-400' => ! $destination,
        'border-slate-400 font-medium text-slate-900' => $destination,
    ])
    @if ($destination)
        style="background-color: {{ $destination['color'] }};"
    @endif
>
    {{ $destination['name'] ?? 'Leeg' }}
</div>
