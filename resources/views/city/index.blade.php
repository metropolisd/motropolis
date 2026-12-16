<x-layouts.app title="Stadsgebied">
    <x-city-grid :grid="$grid" />
    <x-city-area-functions />
    <x-city-quality-of-life :baseline="$qualityOfLifeBaseline" :calculate-url="route('quality-of-life.assignment')" />
</x-layouts.app>
