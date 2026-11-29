const DIRECTIONS = {
    ArrowUp: [-1, 0],
    ArrowDown: [1, 0],
    ArrowLeft: [0, -1],
    ArrowRight: [0, 1],
};

export function initCityGrid(grid) {
    const status = grid.closest('section')?.querySelector('[data-city-grid-selection]');
    const rows = Number(grid.dataset.rows);
    const columns = Number(grid.dataset.columns);

    function cells() {
        return grid.querySelectorAll('[data-city-cell]');
    }

    function cellAt(row, column) {
        return grid.querySelector(`[data-city-cell][data-row="${row}"][data-col="${column}"]`);
    }

    // Roving tabindex: the grid is a single Tab stop, arrow keys move within it.
    function makeTabbable(cell) {
        cells().forEach((other) => {
            other.tabIndex = other === cell ? 0 : -1;
        });
    }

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

    function targetFor(event, row, column) {
        if (event.key in DIRECTIONS) {
            const [rowDelta, columnDelta] = DIRECTIONS[event.key];

            return cellAt(row + rowDelta, column + columnDelta);
        }

        const ctrl = event.ctrlKey || event.metaKey;

        if (event.key === 'Home') {
            return ctrl ? cellAt(1, 1) : cellAt(row, 1);
        }

        if (event.key === 'End') {
            return ctrl ? cellAt(rows, columns) : cellAt(row, columns);
        }

        return undefined;
    }

    grid.addEventListener('focusin', (event) => {
        const cell = event.target.closest('[data-city-cell]');

        if (cell) {
            makeTabbable(cell);
        }
    });

    grid.addEventListener('click', (event) => {
        const cell = event.target.closest('[data-city-cell]');

        if (!cell || !grid.contains(cell)) {
            return;
        }

        makeTabbable(cell);
        select(cell.getAttribute('aria-pressed') === 'true' ? null : cell);
    });

    grid.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            select(null);

            return;
        }

        const current = event.target.closest('[data-city-cell]');

        if (!current) {
            return;
        }

        const target = targetFor(event, Number(current.dataset.row), Number(current.dataset.col));

        if (target === undefined) {
            return;
        }

        event.preventDefault();

        if (target) {
            makeTabbable(target);
            target.focus();
        }
    });

    makeTabbable(grid.querySelector('[data-city-cell][aria-pressed="true"]') ?? cells()[0]);
}

document.querySelectorAll('[data-city-grid]').forEach(initCityGrid);
