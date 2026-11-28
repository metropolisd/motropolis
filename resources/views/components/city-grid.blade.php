@props(['columns', 'cells'])

<section aria-labelledby="city-grid-title" class="max-w-4xl rounded-lg bg-white p-6 shadow-sm">
    <h2 id="city-grid-title" class="mb-4 text-lg font-semibold">Stadsgebied</h2>

    <div
        data-city-grid
        class="grid gap-3"
        style="grid-template-columns: repeat({{ $columns }}, minmax(0, 1fr));"
    >
        @foreach ($cells as $cell)
            <x-city-cell
                :row="$cell['row']"
                :column="$cell['column']"
                :destination="$cell['destination']"
            />
        @endforeach
    </div>

    <p data-city-grid-selection aria-live="polite" class="mt-4 text-sm text-slate-600">
        Geen gebied geselecteerd
    </p>
</section>
