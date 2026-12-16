@props(['area'])

@php
    $position = $area->position;
@endphp

<button
    type="button"
    data-city-cell
    data-area="{{ $position->key() }}"
    data-area-name="{{ $area->name() }}"
    data-functions='@json($area->functions)'
    data-row="{{ $position->row }}"
    data-col="{{ $position->column }}"
    aria-pressed="false"
    aria-rowindex="{{ $position->row }}"
    aria-colindex="{{ $position->column }}"
    aria-label="{{ $position->label() }}: {{ $area->name() }}"
    @class([
        'group relative flex aspect-[4/3] min-h-11 cursor-pointer items-center justify-center rounded-md border p-2 text-center text-xs transition motion-reduce:transition-none sm:text-sm',
        'hover:border-sky-500 hover:shadow-md',
        'focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-slate-900',
        'aria-pressed:border-sky-600 aria-pressed:ring-2 aria-pressed:ring-sky-600',
        'border-slate-300 bg-slate-50 text-slate-600 aria-pressed:bg-sky-50 aria-pressed:text-sky-800' => $area->isEmpty(),
        'border-slate-400 font-medium text-slate-900' => ! $area->isEmpty(),
    ])
    @unless ($area->isEmpty())
        style="background-color: {{ $area->destination['color'] }};"
    @endunless
>
    <span data-city-cell-label>{{ $area->name() }}</span>

    {{-- Visual only: the position is already part of the button's aria-label. --}}
    <span
        data-city-cell-tooltip
        aria-hidden="true"
        class="pointer-events-none absolute top-1 left-1/2 w-max max-w-[calc(100%-0.5rem)] -translate-x-1/2 rounded bg-slate-900 px-2 py-1 text-xs font-normal text-white opacity-0 transition-opacity motion-reduce:transition-none group-hover:opacity-100 group-focus-visible:opacity-100"
    >
        {{ $position->label() }}
    </span>
</button>
