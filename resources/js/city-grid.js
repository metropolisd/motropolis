const DIRECTIONS = {
    ArrowUp: [ -1, 0 ],
    ArrowDown: [ 1, 0 ],
    ArrowLeft: [ 0, -1 ],
    ArrowRight: [ 0, 1 ],
};

export function initCityGrid(grid) {
    const status = grid.closest('section')?.querySelector('[data-city-grid-selection]');
    const functionsPanel = document.querySelector('[data-city-area-functions]');
    const functionsSubtitle = functionsPanel?.querySelector('[data-city-area-functions-subtitle]');
    const functionsAnnouncement = functionsPanel?.querySelector('[data-city-area-functions-announcement]');
    const functionsEmpty = functionsPanel?.querySelector('[data-city-area-functions-empty]');
    const functionsList = functionsPanel?.querySelector('[data-city-area-functions-list]');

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

    function announceFunctions(message) {
        if (!functionsAnnouncement) {
            return;
        }

        functionsAnnouncement.textContent = '';
        requestAnimationFrame(() => {
            functionsAnnouncement.textContent = message;
        });
    }

    function updateFunctionsList(cell, shouldAnnounce = true) {
        if (!functionsPanel || !functionsSubtitle || !functionsEmpty || !functionsList) {
            return;
        }

        functionsList.replaceChildren();

        if (!cell) {
            functionsSubtitle.textContent = 'Geen gebied geselecteerd';
            functionsEmpty.textContent = 'Selecteer een gebied in het stadsgebied om de bijbehorende functies te bekijken.';
            functionsEmpty.hidden = false;
            functionsList.hidden = true;

            if (shouldAnnounce) {
                announceFunctions('Selectie opgeheven. Geen gebied geselecteerd om functies weer te geven.');
            }

            return;
        }

        const positionLabel = `Rij ${cell.dataset.row}, Kolom ${cell.dataset.col}`;
        const areaName = cell.dataset.areaName || 'Leeg';
        const serializedFunctions = cell.dataset.functions;
        let functions;

        if (serializedFunctions === undefined || serializedFunctions.trim() === '') {
            functions = null;
        } else {
            try {
                functions = JSON.parse(serializedFunctions);
            } catch {
                functions = null;
            }
        }

        functionsSubtitle.textContent = `${positionLabel} (${areaName})`;

        const validFunctions = Array.isArray(functions) && functions.every((fn) => {
            if (!fn || typeof fn !== 'object' || Array.isArray(fn)) {
                return false;
            }

            if (typeof fn.id !== 'string' || fn.id.trim() === '') {
                return false;
            }

            if (typeof fn.name !== 'string' || fn.name.trim() === '') {
                return false;
            }

            if (fn.description !== null && fn.description !== undefined && typeof fn.description !== 'string') {
                return false;
            }

            return true;
        });

        if (!validFunctions) {
            functionsEmpty.textContent = 'De functies voor dit gebied konden niet worden geladen.';
            functionsEmpty.hidden = false;
            functionsList.hidden = true;

            if (shouldAnnounce) {
                announceFunctions(`De functies voor ${positionLabel}, ${areaName} konden niet worden geladen.`);
            }

            return;
        }

        if (functions.length === 0) {
            functionsEmpty.textContent = 'Dit gebied heeft nog geen functies.';
            functionsEmpty.hidden = false;
            functionsList.hidden = true;

            if (shouldAnnounce) {
                announceFunctions(`Functielijst bijgewerkt voor ${positionLabel}, ${areaName}: geen functies toegewezen.`);
            }

            return;
        }

        functionsEmpty.hidden = true;
        functionsList.hidden = false;

        const functionNames = [];

        functions.forEach((fn, index) => {
            functionNames.push(fn.name);

            const item = document.createElement('li');
            item.className = 'flex flex-col gap-1 px-4 py-3 text-sm text-slate-800';
            item.dataset.functionId = fn.id;
            item.setAttribute('aria-label', `Functie ${index + 1} van ${functions.length}: ${fn.name}${fn.description ? `. ${fn.description}` : ''}`);

            const name = document.createElement('span');
            name.className = 'font-medium';
            name.textContent = fn.name;
            item.appendChild(name);

            if (fn.description) {
                const description = document.createElement('span');
                description.className = 'text-slate-600';
                description.textContent = fn.description;
                item.appendChild(description);
            }

            functionsList.appendChild(item);
        });

        if (shouldAnnounce) {
            announceFunctions(
                `Functielijst bijgewerkt voor ${positionLabel}, ${areaName}: ${functions.length} ${functions.length === 1 ? 'functie' : 'functies'} beschikbaar (${functionNames.join(', ')}).`
            );
        }
    }

    function select(cell) {
        grid.querySelectorAll('[data-city-cell][aria-pressed="true"]').forEach((selected) => {
            selected.setAttribute('aria-pressed', 'false');
        });

        if (cell) {
            cell.setAttribute('aria-pressed', 'true');
        }

        if (status) {
            if (cell) {
                const areaName = cell.dataset.areaName || 'Leeg';
                status.textContent = `Geselecteerd: Rij ${cell.dataset.row}, Kolom ${cell.dataset.col} (${areaName})`;
            } else {
                status.textContent = 'Geen gebied geselecteerd';
            }
        }

        updateFunctionsList(cell, true);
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

    if (functionsPanel) {
        functionsPanel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                select(null);
            }
        });
    }

    const initiallySelected = grid.querySelector('[data-city-cell][aria-pressed="true"]');
    makeTabbable(initiallySelected ?? cells().item(0));
    updateFunctionsList(initiallySelected, false);
}

document.querySelectorAll('[data-city-grid]').forEach(initCityGrid);
