@props(['grid'])

<section aria-labelledby="city-grid-title" class="max-w-4xl rounded-lg bg-white p-4 shadow-sm sm:p-6">
    <h2 id="city-grid-title" class="mb-1 text-lg font-semibold">Stadsgebied</h2>

    <p id="city-grid-instructions" class="mb-4 text-sm text-slate-600">
        {{ $grid->rows }} rijen en {{ $grid->columns }} kolommen.
        Gebruik de pijltjestoetsen om tussen gebieden te bewegen, Enter of spatie om een gebied te selecteren en Escape om de selectie op te heffen.
    </p>

    {{-- The extra padding keeps focus outlines of edge cells from being clipped by the scroll container. --}}
    <div data-city-grid-scroll class="-m-2 overflow-x-auto p-2">
        <div
            data-city-grid
            data-rows="{{ $grid->rows }}"
            data-columns="{{ $grid->columns }}"
            role="grid"
            aria-rowcount="{{ $grid->rows }}"
            aria-colcount="{{ $grid->columns }}"
            aria-labelledby="city-grid-title"
            aria-describedby="city-grid-instructions"
            class="grid gap-2 sm:gap-3"
            style="grid-template-columns: repeat({{ $grid->columns }}, minmax(5rem, 1fr));"
        >
            @for ($row = 1; $row <= $grid->rows; $row++)
                <div
                    role="row"
                    aria-rowindex="{{ $row }}"
                    class="contents"
                >
                    @for ($column = 1; $column <= $grid->columns; $column++)
                        <div
                            role="gridcell"
                            aria-rowindex="{{ $row }}"
                            aria-colindex="{{ $column }}"
                            aria-selected="false"
                            data-city-grid-cell
                            class="contents"
                        >
                            <x-city-cell :area="$grid->areaAt(new \App\City\GridPosition($row, $column))" />
                        </div>
                    @endfor
                </div>
            @endfor
        </div>
    </div>

    <p
        data-city-grid-selection
        role="status"
        aria-live="polite"
        aria-atomic="true"
        class="mt-4 text-sm text-slate-600"
    >
        Geen gebied geselecteerd
    </p>
</section>
