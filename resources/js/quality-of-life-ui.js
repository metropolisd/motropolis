function points(value) {
    return `${value} ${Math.abs(value) === 1 ? 'punt' : 'punten'}`;
}

function formatDelta(delta) {
    return `${delta > 0 ? '+' : ''}${points(delta)}`;
}

function outcomeFor(delta, isPreview) {
    if (delta === 0) {
        return isPreview ? 'De leefkwaliteit zou gelijk blijven' : 'De leefkwaliteit is gelijk gebleven';
    }
    if (isPreview) {
        return delta > 0 ? 'De leefkwaliteit zou stijgen' : 'De leefkwaliteit zou dalen';
    }
    return delta > 0 ? 'De leefkwaliteit is gestegen' : 'De leefkwaliteit is gedaald';
}

function describeScore(change, isPreview) {
    const range = `van ${change.before.total} naar ${change.after.total}`;
    return isPreview ? `De stadsscore zou ${range} gaan.` : `De stadsscore gaat ${range}.`;
}

function comparisonFor(change) {
    const added = change.trade_offs.find((effect) => effect.kind === 'assigned');
    const removed = change.trade_offs.find((effect) => effect.kind === 'removed');
    if (!added || !removed) {
        return '';
    }

    if (change.delta === 0) {
        return `‘${added.function_name}’ en ‘${removed.function_name}’ dragen hier evenveel bij aan de stadsscore.`;
    }

    const gain = added.value === 0
        ? `‘${added.function_name}’ heeft hier geen effect op de score.`
        : `‘${added.function_name}’ ${added.value > 0 ? 'levert' : 'kost'} ${points(Math.abs(added.value))}${added.value > 0 ? ' op' : ''}.`;
    const loss = removed.value === 0
        ? `‘${removed.function_name}’ had hier geen effect op de score.`
        : `Het ${removed.value < 0 ? 'voordeel' : 'nadeel'} van ‘${removed.function_name}’ (${points(Math.abs(removed.value))}) valt weg.`;
    return `${gain} ${loss}`;
}

function tradeOffItem(tradeOff) {
    const item = document.createElement('li');
    item.className = 'rounded-md border border-slate-200 bg-white p-3 text-sm leading-relaxed text-slate-800';

    const heading = document.createElement('p');
    heading.className = 'font-semibold tabular-nums';
    const label = tradeOff.function_name && tradeOff.function_name !== tradeOff.category_label
        ? `${tradeOff.function_name} · ${tradeOff.category_label}`
        : tradeOff.category_label;
    heading.textContent = `${label}: ${formatDelta(tradeOff.value)}`;
    item.appendChild(heading);

    const explanation = document.createElement('p');
    explanation.className = 'mt-1 text-slate-600';
    explanation.textContent = tradeOff.explanation;
    item.appendChild(explanation);

    return item;
}

export function initQualityOfLifePanel(panel, { getAssignments }) {
    if (!panel) {
        return null;
    }

    const subtitle = panel.querySelector('[data-city-qol-subtitle]');
    const cityTotal = panel.querySelector('[data-city-qol-city-total]');
    const empty = panel.querySelector('[data-city-qol-empty]');
    const loading = panel.querySelector('[data-city-qol-loading]');
    const error = panel.querySelector('[data-city-qol-error]');
    const details = panel.querySelector('[data-city-qol-details]');
    const outcome = panel.querySelector('[data-city-qol-outcome]');
    const comparison = panel.querySelector('[data-city-qol-comparison]');
    const deltaEl = panel.querySelector('[data-city-qol-delta]');
    const scoreRange = panel.querySelector('[data-city-qol-score-range]');
    const scoreDescription = panel.querySelector('[data-city-qol-score-description]');
    const closePreview = panel.querySelector('[data-city-qol-close-preview]');
    const benefits = panel.querySelector('[data-city-qol-benefits]');
    const benefitsList = panel.querySelector('[data-city-qol-benefits-list]');
    const drawbacks = panel.querySelector('[data-city-qol-drawbacks]');
    const drawbacksList = panel.querySelector('[data-city-qol-drawbacks-list]');
    const neutral = panel.querySelector('[data-city-qol-neutral]');
    const announcement = panel.querySelector('[data-city-qol-announcement]');

    const calculateUrl = panel.dataset.calculateUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    let selectedArea = null;
    let selectionTitle = '';
    let appliedChange = null;
    let preview = null;
    let assigning = false;

    function announceChange(title, change, isPreview) {
        const message = [
            isPreview ? `Voorbeeld: ${title}` : title,
            `${outcomeFor(change.delta, isPreview)} (${formatDelta(change.delta)}).`,
            describeScore(change, isPreview),
        ];
        // Keep navigation through previews brief. The full breakdown remains in the panel.
        if (!isPreview) {
            message.push(...change.trade_offs.map((effect) => effect.explanation));
        }
        announcement.textContent = message.join(' ');
    }

    function setLoading(isLoading) {
        if (isLoading) {
            announcement.textContent = '';
        }
        details.setAttribute('aria-busy', String(isLoading));
        loading.hidden = !isLoading;
        empty.hidden = isLoading || !details.hidden;
    }

    function setError(message) {
        if (!error) {
            return;
        }

        if (message) {
            error.hidden = false;
            error.textContent = message;
        } else {
            error.hidden = true;
            error.textContent = '';
        }
    }

    function renderDetails(title, change, isPreview = false) {
        subtitle.textContent = isPreview ? `Voorbeeld: ${title}` : title;
        empty.hidden = Boolean(change);
        details.hidden = !change;
        if (!change) {
            return;
        }

        const delta = change.delta;
        outcome.textContent = `${outcomeFor(delta, isPreview)}:`;
        comparison.textContent = comparisonFor(change);
        comparison.hidden = !comparison.textContent;
        deltaEl.textContent = formatDelta(delta);
        deltaEl.className = `font-semibold ${delta > 0 ? 'text-emerald-700' : delta < 0 ? 'text-amber-800' : 'text-slate-700'}`;
        scoreRange.textContent = `(${change.before.total} → ${change.after.total})`;
        scoreDescription.textContent = describeScore(change, isPreview);

        const positives = change.trade_offs.filter((tradeOff) => tradeOff.polarity === 'positive');
        const negatives = change.trade_offs.filter((tradeOff) => tradeOff.polarity === 'negative');

        if (benefits && benefitsList) {
            benefitsList.replaceChildren();
            benefits.hidden = positives.length === 0;
            positives.forEach((tradeOff) => benefitsList.appendChild(tradeOffItem(tradeOff)));
        }

        if (drawbacks && drawbacksList) {
            drawbacksList.replaceChildren();
            drawbacks.hidden = negatives.length === 0;
            negatives.forEach((tradeOff) => drawbacksList.appendChild(tradeOffItem(tradeOff)));
        }

        if (neutral) {
            const reasons = change.trade_offs.filter((effect) => effect.polarity === 'neutral');
            neutral.textContent = reasons.map((effect) => effect.explanation).join(' ');
            neutral.hidden = reasons.length === 0;
        }
    }

    function selectArea(area, positionLabel, assignedFunction) {
        cancelPreview();
        announcement.textContent = '';
        setError(null);
        selectedArea = area;
        appliedChange = null;
        selectionTitle = area
            ? `${positionLabel}: kies een functie of bekijk een voorbeeld.`
            : 'Selecteer een gebied en een functie om de gevolgen te zien.';

        const impact = assignedFunction?.quality_of_life;
        if (impact) {
            selectionTitle = `${positionLabel}: ${assignedFunction.name} (${formatDelta(impact.value)}). ${impact.explanation}`;
        }
        renderDetails(selectionTitle, null);
    }

    async function calculate(area, functionId, signal) {
        if (!calculateUrl || !csrf) {
            throw new Error('Leefkwaliteit kon niet worden berekend: configuratie ontbreekt.');
        }

        let response, payload;
        try {
            response = await fetch(calculateUrl, {
                signal,
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    area,
                    function_id: functionId,
                    assignments: getAssignments(),
                }),
            });

            payload = await response.json();
        } catch {
            throw new Error('Leefkwaliteit kon niet worden berekend. Controleer je verbinding en probeer opnieuw.');
        }

        if (!response.ok) {
            throw new Error(payload.message ?? 'Leefkwaliteit kon niet worden berekend.');
        }

        return payload;
    }

    async function confirmAssignment(area, functionId, position, action) {
        // A completed preview was calculated against this same, still unchanged grid.
        const cached = preview?.area === area && preview.functionId === functionId ? preview.change : null;
        cancelPreview();
        assigning = true;
        setLoading(true);
        setError(null);

        try {
            const change = cached ?? await calculate(area, functionId);
            const title = `${position}: ${action}`;
            cityTotal.textContent = String(change.after.total);
            if (selectedArea === area) {
                selectionTitle = title;
                appliedChange = change;
                renderDetails(title, change);
            }

            announceChange(title, change, false);
            return true;
        } catch (error) {
            setError(`${position}: ${error.message}`);
            return false;
        } finally {
            assigning = false;
            setLoading(false);
        }
    }

    function schedulePreview(area, functionId, title, trigger = null) {
        if (assigning || area !== selectedArea) {
            return;
        }
        // An explicitly opened preview stays available while the user reads or navigates it.
        if (!trigger && (preview?.trigger || preview?.functionId === functionId)) {
            return;
        }

        cancelPreview();
        const controller = new AbortController();
        const { signal } = controller;
        preview = { area, functionId, controller, trigger };

        async function loadPreview() {
            setLoading(true);
            setError(null);
            try {
                const change = await calculate(area, functionId, signal);
                if (!signal.aborted) {
                    preview.change = change;
                    renderDetails(title, change, true);
                    announceChange(title, change, true);
                }
            } catch (error) {
                if (!signal.aborted) {
                    setError(error.message);
                }
            } finally {
                if (!signal.aborted) {
                    setLoading(false);
                }
            }
        }

        if (trigger) {
            closePreview.hidden = false;
            renderDetails(title, null, true);
            loadPreview();
            panel.focus();
        } else {
            preview.timer = setTimeout(loadPreview, 200);
        }
    }

    function cancelPreview() {
        if (!preview) {
            return;
        }
        clearTimeout(preview.timer);
        preview.controller.abort();
        preview = null;
        closePreview.hidden = true;
        announcement.textContent = '';
        setLoading(false);
        setError(null);
        renderDetails(selectionTitle, appliedChange);
    }

    function leaveFunction() {
        if (!preview?.trigger) {
            cancelPreview();
        }
    }

    function dismissPreview() {
        const trigger = preview?.trigger;
        cancelPreview();
        trigger?.focus();
    }

    closePreview.addEventListener('click', dismissPreview);
    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && preview?.trigger) {
            event.preventDefault();
            dismissPreview();
        }
    });

    return { selectArea, confirmAssignment, schedulePreview, leaveFunction };
}