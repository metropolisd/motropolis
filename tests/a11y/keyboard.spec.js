import { expect, test } from './helpers.js';

// No test in this file may use the mouse.

async function expectFocusOrder(page, key, stops) {
    for (const stop of stops) {
        await page.keyboard.press(key);
        await expect(stop).toBeFocused();
    }
}

test('arrow keys, Home and End move through the grid and stop at its edges', async ({ city }) => {
    await city.press('Tab');
    await expect(city.cell(1, 1)).toBeFocused();

    for (const [key, row, column] of [
        ['ArrowLeft', 1, 1],
        ['ArrowUp', 1, 1],
        ['ArrowRight', 1, 2],
        ['ArrowDown', 2, 2],
        ['End', 2, 4],
        ['ArrowRight', 2, 4],
        ['Home', 2, 1],
        ['Control+End', 3, 4],
        ['ArrowDown', 3, 4],
        ['Control+Home', 1, 1],
    ]) {
        await city.press(key);
        await expect(city.cell(row, column), key).toBeFocused();
    }
});

test('Tab skips the function list while no area is selected', async ({ city, page }) => {
    await expectFocusOrder(page, 'Tab', [city.cell(1, 1), city.impact]);
    await city.press('Tab');
    await expect(city.impact).not.toBeFocused();
});

test('Tab follows the reading order in both directions without trapping focus', async ({ city, page }) => {
    await city.press('Tab', 'Enter');

    const stops = [
        city.list,
        city.fn('housing'),
        city.preview('housing'),
        city.fn('parks'),
        city.preview('parks'),
        city.impact,
    ];
    await expectFocusOrder(page, 'Tab', stops);
    await expectFocusOrder(page, 'Shift+Tab', [...stops.slice(0, -1).reverse(), city.cell(1, 1)]);

    // Focus leaves the page at both ends.
    await city.press('Shift+Tab');
    await expect(city.cell(1, 1)).not.toBeFocused();
    await city.cell(1, 1).focus();
    await expectFocusOrder(page, 'Tab', stops);
    await city.press('Tab');
    await expect(city.impact).not.toBeFocused();
});

test('an area can be found, given a function and cleared again', async ({ city }) => {
    await city.press('Tab', 'ArrowDown', 'ArrowRight', 'Space');
    await expect(city.cell(2, 2)).toBeFocused();
    await expect(city.cell(2, 2)).toHaveAttribute('aria-pressed', 'true');

    await city.press('Tab', 'ArrowDown', 'ArrowDown', 'Enter');
    await expect(city.fn('commercial')).toHaveAttribute('aria-pressed', 'true');
    await expect(city.fn('commercial')).toBeFocused();
    await expect(city.cell(2, 2)).toHaveAccessibleName('Rij 2, Kolom 2: Commercieel');

    await city.press('Space');
    await expect(city.fn('commercial')).toHaveAttribute('aria-pressed', 'false');
    await expect(city.cell(2, 2)).toHaveAccessibleName('Rij 2, Kolom 2: Leeg');

    await city.press('Escape');
    await expect(city.cell(2, 2)).toBeFocused();
    await expect(city.cell(2, 2)).toHaveAttribute('aria-pressed', 'false');
    await expect(city.list).toBeHidden();
});

for (const close of [['Escape'], ['Tab', 'Enter']]) {
    test(`a preview moves focus to the result and ${close.join(' + ')} returns it`, async ({ city, page }) => {
        await city.press('Tab', 'Enter', 'Tab', 'ArrowDown', 'ArrowRight', 'Enter');
        await expect(city.impact).toBeFocused();
        await expect(city.closePreview).toBeVisible();
        await expect(city.impact).toContainText('zou stijgen');

        await city.press(...close);
        await expect(city.preview('housing')).toBeFocused();
        await expect(city.closePreview).toBeHidden();
        await expect(page.locator('[data-city-qol-city-total]')).toHaveText('50');
        await expect(city.cell(1, 1)).toHaveAccessibleName('Rij 1, Kolom 1: Leeg');
    });
}

test('a failed assignment keeps focus on the function so it can be retried', async ({ city, page }) => {
    await page.route('**/quality-of-life/assignment', (route) => route.abort());
    await city.press('Tab', 'Enter', 'Tab', 'ArrowDown', 'Enter');
    await expect(page.getByRole('alert')).toBeVisible();
    await expect(city.fn('housing')).toBeFocused();

    await page.unroute('**/quality-of-life/assignment');
    await city.press('Enter');
    await expect(city.fn('housing')).toHaveAttribute('aria-pressed', 'true');
    await expect(page.getByRole('alert')).toBeHidden();
});

test('every Tab stop has a visible focus outline and is scrolled into view', async ({ city, page }) => {
    await page.setViewportSize({ width: 320, height: 480 });
    await city.press('Tab', 'Enter', 'Tab', 'ArrowDown', 'ArrowRight', 'Enter');
    await expect(city.closePreview).toBeVisible();
    await city.cell(1, 1).focus();

    const stops = [
        city.cell(1, 1),
        city.list,
        city.fn('housing'),
        city.preview('housing'),
        city.fn('parks'),
        city.preview('parks'),
        city.impact,
        city.closePreview,
    ];

    for (const [index, stop] of stops.entries()) {
        if (index > 0) {
            await city.press('Tab');
        }
        await expect(stop).toBeFocused();
        await expect(stop).toHaveCSS('outline-style', 'solid');
        await expect(stop).toHaveCSS('outline-width', '3px');
        await expect(stop).toBeInViewport();
    }
});
