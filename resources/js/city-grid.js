import { initQualityOfLifePanel } from './quality-of-life-ui.js';

const DIRECTIONS = {
    ArrowUp: [ -1, 0 ],
    ArrowDown: [ 1, 0 ],
    ArrowLeft: [ 0, -1 ],
    ArrowRight: [ 0, 1 ],
};

const FUNCTION_COLORS = {
    housing: '#bbf7d0',
    parks: '#86efac',
    commercial: '#fde68a',
};

function positionOf(cell) {
    return `Rij ${cell.dataset.row}, Kolom ${cell.dataset.col}`;
}

export function initCityGrid(grid) {
    const status = grid.closest('section')?.querySelector('[data-city-grid-selection]');
    const functionsPanel = document.querySelector('[data-city-area-functions]');
    const functionsSubtitle = functionsPanel?.querySelector('[data-city-area-functions-subtitle]');
    const functionsAnnouncement = functionsPanel?.querySelector('[data-city-area-functions-announcement]');
    const functionsEmpty = functionsPanel?.querySelector('[data-city-area-functions-empty]');
    const functionsList = functionsPanel?.querySelector('[data-city-area-functions-list]');

    const rows = Number(grid.dataset.rows);
    const columns = Number(grid.dataset.columns);
    let assignmentQueue = Promise.resolve();
    const qualityOfLife = initQualityOfLifePanel(document.querySelector('[data-city-quality-of-life]'), {
        getAssignments: () => {
            const assignments = {};

            cells().forEach((cell) => {
                const functionId = cell.dataset.assignedFunctionId;

                if (functionId && cell.dataset.area) {
                    assignments[cell.dataset.area] = functionId;
                }
            });

            return assignments;
        },
    });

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

    function updateFunctionButtons(cell, functions) {
        functionsList.querySelectorAll('[data-function-id]').forEach((button, index) => {
            const fn = functions[index];
            const assigned = cell.dataset.assignedFunctionId === fn.id;
            button.setAttribute('aria-pressed', String(assigned));
            button.setAttribute('aria-label', `Functie ${index + 1} van ${functions.length}: ${fn.name}${fn.description ? `. ${fn.description}` : ''} Druk op Enter of spatie om ${assigned ? 'de toewijzing ongedaan te maken' : 'deze functie toe te wijzen'}.`);
            const preview = button.parentElement.querySelector('[data-function-preview]');
            preview?.setAttribute('aria-label', `Voorbeeld: ${fn.name} ${assigned ? 'verwijderen' : 'toewijzen'}`);
        });
    }

    async function assignFunction(cell, fn, functions) {
        const position = positionOf(cell);
        const removing = cell.dataset.assignedFunctionId === fn.id;
        const nextId = removing ? null : fn.id;
        const action = `${fn.name} ${removing ? 'verwijderd' : 'toegewezen'}.`;

        const confirmed = await qualityOfLife?.confirmAssignment(cell.dataset.area, nextId, position, action);
        if (confirmed === false) {
            return;
        }

        if (removing) {
            delete cell.dataset.assignedFunctionId;
            cell.style.removeProperty('background-color');
        } else {
            cell.dataset.assignedFunctionId = fn.id;
            cell.style.backgroundColor = FUNCTION_COLORS[fn.id] || '#bae6fd';
        }

        const areaName = removing ? 'Leeg' : fn.name;
        cell.dataset.areaName = areaName;
        cell.setAttribute('aria-label', `${position}: ${areaName}`);
        const label = cell.querySelector('[data-city-cell-label]');
        if (label) {
            label.textContent = areaName;
        }

        // The planner may have selected a different area while the calculation was running.
        if (cell.getAttribute('aria-pressed') === 'true') {
            if (status) {
                status.textContent = `Geselecteerd: ${position} (${areaName})`;
            }
            functionsSubtitle.textContent = `${position} (${areaName})`;
            updateFunctionButtons(cell, functions);
        }
        if (!qualityOfLife) {
            announceFunctions(`${position}: ${action}`);
        }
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
            qualityOfLife?.selectArea(null);

            if (shouldAnnounce) {
                announceFunctions('Selectie opgeheven. Geen gebied geselecteerd om functies weer te geven.');
            }

            return;
        }

        const positionLabel = positionOf(cell);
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

        const assigned = validFunctions && functions.find((fn) => fn.id === cell.dataset.assignedFunctionId);
        qualityOfLife?.selectArea(cell.dataset.area, positionLabel, assigned);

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

        functions.forEach((fn) => {
            functionNames.push(fn.name);

            const item = document.createElement('li');
            item.className = 'flex flex-wrap items-center gap-2 p-2 wrap-anywhere';

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'flex min-h-11 min-w-0 grow basis-48 flex-col gap-1 rounded-md px-3 py-3 text-left text-sm text-slate-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-slate-900 aria-pressed:bg-sky-100 aria-pressed:ring-2 aria-pressed:ring-sky-600';
            button.dataset.functionId = fn.id;

            const name = document.createElement('span');
            name.className = 'font-medium';
            name.textContent = fn.name;
            button.appendChild(name);

            if (fn.description) {
                const description = document.createElement('span');
                description.className = 'text-slate-600';
                description.textContent = fn.description;
                button.appendChild(description);
            }

            button.addEventListener('click', () => {
                // Calculate each click against the grid left by the previous one.
                assignmentQueue = assignmentQueue.then(() => assignFunction(cell, fn, functions));
            });
            item.appendChild(button);

            if (qualityOfLife) {
                const preview = document.createElement('button');
                preview.type = 'button';
                preview.dataset.functionPreview = fn.id;
                preview.textContent = 'Voorbeeld';
                preview.className = 'min-h-11 rounded-md border border-slate-500 px-3 py-2 text-sm font-medium text-slate-800 hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-slate-900';
                preview.setAttribute('aria-controls', 'city-quality-of-life');
                button.setAttribute('aria-controls', 'city-quality-of-life');

                const previewAssignment = (trigger = null) => {
                    const removing = cell.dataset.assignedFunctionId === fn.id;
                    qualityOfLife.schedulePreview(
                        cell.dataset.area,
                        removing ? null : fn.id,
                        `${positionLabel}, ${fn.name} ${removing ? 'verwijderen' : 'toewijzen'}.`,
                        trigger,
                    );
                };
                button.addEventListener('mouseenter', () => previewAssignment());
                button.addEventListener('focusin', () => previewAssignment());
                button.addEventListener('mouseleave', qualityOfLife.leaveFunction);
                button.addEventListener('focusout', qualityOfLife.leaveFunction);
                preview.addEventListener('click', () => previewAssignment(preview));
                item.appendChild(preview);
            }

            functionsList.appendChild(item);
        });
        updateFunctionButtons(cell, functions);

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

        grid.querySelectorAll('[data-city-grid-cell][aria-selected="true"]').forEach((selected) => {
            selected.setAttribute('aria-selected', 'false');
        });

        if (cell) {
            cell.setAttribute('aria-pressed', 'true');
            cell.closest('[data-city-grid-cell]')?.setAttribute('aria-selected', 'true');
        }

        if (status) {
            if (cell) {
                const areaName = cell.dataset.areaName || 'Leeg';
                status.textContent = `Geselecteerd: ${positionOf(cell)} (${areaName})`;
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

    // Up and down move between functions, left and right between a function and its preview button.
    function functionTargetFor(event) {
        const items = [...functionsList.children];
        const last = items.length - 1;

        if (event.target === functionsList) {
            const entry = { ArrowDown: 0, Home: 0, ArrowUp: last, End: last }[event.key];

            return items[entry]?.querySelector('[data-function-id]');
        }

        const button = event.target.closest('button');
        const item = button?.closest('li');
        const index = items.indexOf(item);

        if (index === -1) {
            return undefined;
        }

        if (event.key === 'ArrowLeft') {
            return item.querySelector('[data-function-id]');
        }

        if (event.key === 'ArrowRight') {
            return item.querySelector('[data-function-preview]');
        }

        const targetIndex = {
            ArrowDown: index === last ? 0 : index + 1,
            ArrowUp: index === 0 ? last : index - 1,
            Home: 0,
            End: last,
        }[event.key];
        const column = button.dataset.functionPreview ? '[data-function-preview]' : '[data-function-id]';

        return items[targetIndex]?.querySelector(column);
    }

    functionsPanel?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();

            // Clearing the selection removes the focused button, so return focus to its area.
            const cell = grid.querySelector('[data-city-cell][aria-pressed="true"]');
            select(null);
            cell?.focus();

            return;
        }

        // Holding Enter would otherwise keep toggling the assignment.
        if (event.key === 'Enter' && event.repeat) {
            event.preventDefault();

            return;
        }

        // Leave browser shortcuts such as Alt+ArrowLeft alone.
        if (!functionsList || event.altKey || event.ctrlKey || event.metaKey) {
            return;
        }

        const target = functionTargetFor(event);

        if (target) {
            event.preventDefault();
            target.focus();
        }
    });

    const initiallySelected = grid.querySelector('[data-city-cell][aria-pressed="true"]');
    makeTabbable(initiallySelected ?? cells().item(0));
    updateFunctionsList(initiallySelected, false);
}
