import AxeBuilder from '@axe-core/playwright';
import { expect, test } from './helpers.js';

// Every state the planner can reach, since most of the function UI is rendered by JavaScript.
const states = {
    'nothing selected': async () => {},
    'area with functions selected': ({ city }) => city.cell(1, 1).click(),
    'area without functions selected': ({ city }) => city.cell(1, 4).click(),
    'function assigned': async ({ city }) => {
        await city.cell(1, 1).click();
        await city.fn('housing').click();
        await expect(city.fn('housing')).toHaveAttribute('aria-pressed', 'true');
    },
    'function assigned to an area that is no longer selected': async ({ city }) => {
        await city.cell(1, 3).click();
        await city.fn('commercial').click();
        await expect(city.fn('commercial')).toHaveAttribute('aria-pressed', 'true');
        await city.cell(1, 1).click();
    },
    'preview open': async ({ city }) => {
        await city.cell(1, 1).click();
        await city.preview('parks').click();
        await expect(city.impact).toContainText('zou stijgen');
    },
    'calculation failed': async ({ city, page }) => {
        await page.route('**/quality-of-life/assignment', (route) => route.abort());
        await city.cell(1, 1).click();
        await city.fn('housing').click();
        await expect(page.getByRole('alert')).toBeVisible();
    },
};

for (const [name, reach] of Object.entries(states)) {
    test(`no WCAG A/AA violations: ${name}`, async ({ city, page }) => {
        // Colour transitions would otherwise be measured halfway.
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await reach({ city, page });

        const { violations } = await new AxeBuilder({ page })
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
            // Experimental rule that also counts the aria-hidden tooltip and joins the name and
            // description of a function without a space. labels.spec.js checks this instead.
            .disableRules('label-content-name-mismatch')
            .analyze();

        expect(violations.map(({ id, help, nodes }) => ({
            id,
            help,
            elements: nodes.map(({ target, failureSummary }) => `${target}: ${failureSummary}`),
        }))).toEqual([]);
    });
}
