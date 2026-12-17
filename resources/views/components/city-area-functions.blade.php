<section
    role="region"
    aria-labelledby="city-area-functions-title"
    aria-describedby="city-area-functions-subtitle"
    data-city-area-functions
    class="mt-6 max-w-4xl rounded-lg bg-white p-4 shadow-sm sm:p-6"
>
    <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="city-area-functions-title" class="text-lg font-semibold">
            Mogelijke functies in gebied
        </h2>

        <p
            id="city-area-functions-subtitle"
            data-city-area-functions-subtitle
            class="text-sm font-medium text-slate-600"
        >
            Geen gebied geselecteerd
        </p>
    </div>

    <p id="city-area-functions-instructions" class="mb-4 text-sm text-slate-600">
        Ga met Tab naar de lijst. Gebruik pijl omhoog en omlaag om tussen functies te bewegen, pijl links en rechts om te wisselen tussen een functie en het voorbeeld, Enter of spatie om te kiezen en Escape om terug te gaan naar het stadsgebied en de selectie op te heffen.
    </p>

    <!-- Screen-reader live region for immediate function list updates -->
    <div
        data-city-area-functions-announcement
        role="status"
        aria-live="polite"
        aria-atomic="true"
        class="sr-only"
    ></div>

    <p
        data-city-area-functions-empty
        class="rounded-md border border-dashed border-slate-300 bg-slate-50 p-4 text-sm text-slate-600"
    >
        Selecteer een gebied in het stadsgebied om de bijbehorende functies te bekijken.
    </p>

    <ul
        data-city-area-functions-list
        tabindex="0"
        aria-labelledby="city-area-functions-title"
        aria-describedby="city-area-functions-subtitle city-area-functions-instructions"
        hidden
        class="divide-y divide-slate-200 rounded-md border border-slate-200 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-slate-900"
    ></ul>
</section>
