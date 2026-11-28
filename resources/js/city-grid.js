export function initCityGrid(grid) {
    const status = grid.parentElement.querySelector('[data-city-grid-selection]');

    function select(cell) {
        grid.querySelectorAll('[data-city-cell][aria-pressed="true"]').forEach((selected) => {
            selected.setAttribute('aria-pressed', 'false');
        });

        if (cell) {
            cell.setAttribute('aria-pressed', 'true');
        }

        if (status) {
            status.textContent = cell
                ? `Geselecteerd: Rij ${cell.dataset.row}, Kolom ${cell.dataset.col}`
                : 'Geen gebied geselecteerd';
        }
    }

    grid.addEventListener('click', (event) => {
        const cell = event.target.closest('[data-city-cell]');

        if (!cell || !grid.contains(cell)) {
            return;
        }

        select(cell.getAttribute('aria-pressed') === 'true' ? null : cell);
    });

    grid.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            select(null);
        }
    });
}

document.querySelectorAll('[data-city-grid]').forEach(initCityGrid);
