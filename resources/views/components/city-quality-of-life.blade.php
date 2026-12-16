@props(['baseline', 'calculateUrl'])

<section
    id="city-quality-of-life"
    data-city-quality-of-life
    data-baseline="{{ $baseline }}"
    data-calculate-url="{{ $calculateUrl }}"
    role="region"
    tabindex="0"
    aria-labelledby="city-qol-title"
    aria-describedby="city-qol-score city-qol-subtitle"
    class="mt-6 w-full min-w-0 max-w-4xl scroll-mt-4 rounded-lg bg-white p-4 wrap-anywhere shadow-sm focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-slate-900 sm:p-6"
>
    <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-baseline sm:justify-between">
        <h2 id="city-qol-title" class="text-lg font-semibold">
            Gevolgen voor leefkwaliteit
        </h2>

        <p id="city-qol-score" class="text-sm text-slate-700 tabular-nums">
            Stadsscore:
            <span data-city-qol-city-total class="text-lg font-semibold text-slate-900">{{ $baseline }}</span>
            <span class="text-slate-600">(basis {{ $baseline }})</span>
        </p>
    </div>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <p id="city-qol-subtitle" data-city-qol-subtitle class="text-sm font-medium text-slate-700">
            Selecteer een gebied en een functie om de gevolgen te zien.
        </p>
        <button
            type="button"
            data-city-qol-close-preview
            hidden
            class="min-h-11 rounded-md border border-slate-500 px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
        >
            Sluit voorbeeld
        </button>
    </div>

    <div data-city-qol-announcement role="status" aria-live="polite" aria-atomic="true" class="sr-only"></div>

    <p
        data-city-qol-empty
        class="rounded-md border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600"
    >
        Kies ‘Voorbeeld’ om de gevolgen te bekijken zonder de stadsscore te wijzigen.
        Kies de functie zelf om die toe te wijzen of weer te verwijderen.
    </p>

    <p data-city-qol-loading role="status" hidden class="text-sm text-slate-600">
        Leefkwaliteit berekenen…
    </p>

    <p data-city-qol-error role="alert" aria-atomic="true" hidden class="rounded-md border border-rose-300 bg-rose-50 p-3 text-sm text-rose-900"></p>

    <div data-city-qol-details aria-busy="false" hidden class="space-y-4">
        <div
            data-city-qol-net-effect
            class="rounded-md border border-slate-200 bg-slate-50 p-3 text-sm sm:px-4"
        >
            <p class="flex flex-wrap items-baseline gap-x-2 gap-y-1 tabular-nums">
                <span data-city-qol-outcome class="w-full font-semibold text-slate-900 sm:w-auto"></span>
                <span data-city-qol-delta></span>
                <span data-city-qol-score-range aria-hidden="true" class="text-slate-700"></span>
                <span data-city-qol-score-description class="sr-only"></span>
            </p>
            <p data-city-qol-comparison hidden class="mt-2 text-slate-700"></p>
        </div>

        <div class="flex flex-col gap-4 sm:flex-row">
            <div data-city-qol-benefits hidden class="min-w-0 sm:flex-1">
                <h3 id="city-qol-benefits-title" class="mb-2 font-semibold text-emerald-800">Voordelen</h3>
                <ul data-city-qol-benefits-list role="list" aria-labelledby="city-qol-benefits-title" class="space-y-2"></ul>
            </div>
            <div data-city-qol-drawbacks hidden class="min-w-0 sm:flex-1">
                <h3 id="city-qol-drawbacks-title" class="mb-2 font-semibold text-amber-900">Nadelen</h3>
                <ul data-city-qol-drawbacks-list role="list" aria-labelledby="city-qol-drawbacks-title" class="space-y-2"></ul>
            </div>
        </div>

        <p data-city-qol-neutral hidden class="text-sm text-slate-600"></p>
    </div>
</section>