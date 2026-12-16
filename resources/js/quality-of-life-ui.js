function formatDelta(delta) {
    if (delta > 0) {
        return `+${delta}`;
    }

    return String(delta);
}

function tradeOffItem(tradeOff) {
    const item = document.createElement('li');
    item.className = 'rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800';

    const heading = document.createElement('p');
    heading.className = 'font-medium';
    heading.textContent = `${tradeOff.category_label}: ${formatDelta(tradeOff.value)} punten`;
    item.appendChild(heading);

    const explanation = document.createElement('p');
    explanation.className = 'mt-1 text-slate-600';
    explanation.textContent = tradeOff.explanation;
    item.appendChild(explanation);

    return item;
}

export function initQualityOfLifePanel(panel, { getAssignments }) {
    if (!panel) {
        return { reset() {}, refreshForAssignment() { return Promise.resolve(); } };
    }

    const subtitle = panel.querySelector('[data-city-qol-subtitle]');
    const cityTotal = panel.querySelector('[data-city-qol-city-total]');
    const empty = panel.querySelector('[data-city-qol-empty]');
    const loading = panel.querySelector('[data-city-qol-loading]');
    const error = panel.querySelector('[data-city-qol-error]');
    const details = panel.querySelector('[data-city-qol-details]');
    const deltaEl = panel.querySelector('[data-city-qol-delta]');
    const scoreRange = panel.querySelector('[data-city-qol-score-range]');
    const benefits = panel.querySelector('[data-city-qol-benefits]');
    const benefitsList = panel.querySelector('[data-city-qol-benefits-list]');
    const drawbacks = panel.querySelector('[data-city-qol-drawbacks]');
    const drawbacksList = panel.querySelector('[data-city-qol-drawbacks-list]');
    const neutral = panel.querySelector('[data-city-qol-neutral]');
    const announcement = panel.querySelector('[data-city-qol-announcement]');

    const baseline = Number(panel.dataset.baseline) || 50;
    const calculateUrl = panel.dataset.calculateUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    let previewTimer = null;
    let requestId = 0;
    let suppressPreviewUntil = 0;

    function setCityTotal(total) {
        if (cityTotal) {
            cityTotal.textContent = String(total);
        }
    }

    function announce(message) {
        if (!announcement) {
            return;
        }

        announcement.textContent = '';
        requestAnimationFrame(() => {
            announcement.textContent = message;
        });
    }

    function setLoading(isLoading) {
        if (loading) {
            loading.hidden = !isLoading;
        }
    }

    function setError(message) {
        if (!error) {
            return;
        }

        if (message) {
            error.textContent = message;
            error.hidden = false;
        } else {
            error.hidden = true;
            error.textContent = '';
        }
    }

    function reset() {
        if (previewTimer) {
            clearTimeout(previewTimer);
            previewTimer = null;
        }

        setLoading(false);
        setError(null);

        if (subtitle) {
            subtitle.textContent = 'Selecteer een gebied en een functie om de gevolgen te zien.';
        }

        if (empty) {
            empty.hidden = false;
        }

        if (details) {
            details.hidden = true;
        }

        setCityTotal(baseline);
    }

    function onAreaSelected(positionLabel) {
        setError(null);

        if (subtitle) {
            subtitle.textContent = `${positionLabel}: beweeg over een functie of wijs een toe om de leefkwaliteit te berekenen.`;
        }

        if (empty) {
            empty.hidden = false;
        }

        if (details) {
            details.hidden = true;
        }
    }

    function renderChange(change, { announceChange = false } = {}) {
        setLoading(false);
        setError(null);

        if (empty) {
            empty.hidden = true;
        }

        if (!details || !deltaEl || !scoreRange) {
            return;
        }

        details.hidden = false;
        setCityTotal(change.after.total);

        const delta = change.delta;
        deltaEl.textContent = `${formatDelta(delta)} punten`;
        deltaEl.className = `ml-1 font-semibold ${delta > 0 ? 'text-emerald-700' : delta < 0 ? 'text-amber-800' : 'text-slate-700'}`;
        scoreRange.textContent = `(${change.before.total} → ${change.after.total})`;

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
            neutral.hidden = positives.length > 0 || negatives.length > 0;
        }

        if (announceChange) {
            const direction = delta > 0 ? 'gestegen' : delta < 0 ? 'gedaald' : 'ongewijzigd';
            announce(`Leefkwaliteit ${direction} met ${formatDelta(delta)} punten. Nieuwe stadsscore ${change.after.total}.`);
        }
    }

    function suppressPreview(ms = 500) {
        suppressPreviewUntil = Date.now() + ms;
        cancelPreview();
    }

    function previewIsSuppressed() {
        return Date.now() < suppressPreviewUntil;
    }

    async function refreshForAssignment(area, functionId, options = {}) {
        if (!calculateUrl || !csrf) {
            setError('Leefkwaliteit kon niet worden berekend: configuratie ontbreekt.');
            return null;
        }

        if (options.confirmAssignment) {
            cancelPreview();
            suppressPreview();
        }

        const currentRequest = ++requestId;
        setLoading(true);
        setError(null);

        try {
            const response = await fetch(calculateUrl, {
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

            const payload = await response.json();

            if (currentRequest !== requestId) {
                return null;
            }

            if (!response.ok) {
                setLoading(false);
                setError(payload.message ?? 'Leefkwaliteit kon niet worden berekend.');
                return null;
            }

            renderChange(payload, options);
            return payload;
        } catch {
            if (currentRequest !== requestId) {
                return null;
            }

            setLoading(false);
            setError('Leefkwaliteit kon niet worden berekend. Controleer je verbinding en probeer opnieuw.');
            return null;
        }
    }

    function schedulePreview(area, functionId, options = {}) {
        if (previewIsSuppressed()) {
            return;
        }

        if (previewTimer) {
            clearTimeout(previewTimer);
        }

        previewTimer = setTimeout(() => {
            previewTimer = null;

            if (previewIsSuppressed()) {
                return;
            }

            if (subtitle) {
                subtitle.textContent = options.mode === 'remove'
                    ? 'Voorbeeld: gevolgen als je deze toewijzing ongedaan maakt.'
                    : 'Voorbeeld: gevolgen als je deze functie toewijst.';
            }

            refreshForAssignment(area, functionId);
        }, 200);
    }

    function cancelPreview() {
        if (previewTimer) {
            clearTimeout(previewTimer);
            previewTimer = null;
        }
    }

    setCityTotal(baseline);

    return {
        reset,
        onAreaSelected,
        refreshForAssignment,
        schedulePreview,
        cancelPreview,
    };
}