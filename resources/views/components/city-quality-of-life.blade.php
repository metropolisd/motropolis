@props(['baseline', 'calculateUrl'])

<section
    data-city-quality-of-life
    data-baseline="{{ $baseline }}"
    data-calculate-url="{{ $calculateUrl }}"
    aria-labelledby="city-qol-title"
    class="mt-6 max-w-4xl rounded-lg bg-white p-4 shadow-sm sm:p-6"
>
    <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="city-qol-title" class="text-lg font-semibold">
            Gevolgen voor leefkwaliteit
        </h2>

        <p class="text-sm text-slate-600">
            Stadsscore:
            <span data-city-qol-city-total class="font-semibold text-slate-900">{{ $baseline }}</span>
            <span class="text-slate-500">(basis {{ $baseline }})</span>
        </p>
    </div>

    <p
        data-city-qol-subtitle
        class="mb-3 text-sm font-medium text-slate-600"
    >
        Selecteer een gebied en een functie om de gevolgen te zien.
    </p>

    <div data-city-qol-announcement role="status" aria-live="polite" aria-atomic="true" class="sr-only"></div>

    <p
        data-city-qol-empty
        class="rounded-md border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600"
    >
        Wijs een functie toe of beweeg over een functie in de lijst om voordelen, nadelen en het netto effect te bekijken.
    </p>

    <p data-city-qol-loading hidden class="text-sm text-slate-600">
        Leefkwaliteit berekenen…
    </p>

    <p data-city-qol-error hidden class="rounded-md border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"></p>

    <div data-city-qol-details hidden class="space-y-4">
        <div
            data-city-qol-net-effect
            class="rounded-md border border-slate-200 bg-slate-50 px-4 py-3 text-sm"
        >
            <span class="font-medium text-slate-700">Netto effect op de stadsscore:</span>
            <span data-city-qol-delta class="ml-1 font-semibold"></span>
            <span data-city-qol-score-range class="ml-1 text-slate-600"></span>
        </div>

        <div data-city-qol-benefits hidden>
            <h3 class="mb-2 text-sm font-semibold text-emerald-800">Voordelen</h3>
            <ul data-city-qol-benefits-list class="space-y-2"></ul>
        </div>

        <div data-city-qol-drawbacks hidden>
            <h3 class="mb-2 text-sm font-semibold text-amber-900">Nadelen</h3>
            <ul data-city-qol-drawbacks-list class="space-y-2"></ul>
        </div>

        <p data-city-qol-neutral hidden class="text-sm text-slate-600">
            Deze toewijzing heeft geen meetbaar positief of negatief effect op de leefkwaliteit.
        </p>
    </div>
</section>