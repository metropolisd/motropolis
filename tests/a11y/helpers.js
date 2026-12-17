import { test as base, expect } from '@playwright/test';

export { expect };

// Records what the live regions say, because a message may be replaced before a test can read it.
function recordAnnouncements() {
    window.announcements = [];
    const last = new Map();

    const observer = new MutationObserver((mutations) => {
        const regions = new Set(mutations.map(({ target }) => {
            const element = target.nodeType === Node.ELEMENT_NODE ? target : target.parentElement;

            return element?.closest('[aria-live], [role="status"], [role="alert"]');
        }));

        regions.delete(undefined);
        regions.delete(null);
        regions.forEach((region) => {
            const text = region.closest('[hidden]') ? '' : region.textContent.replace(/\s+/g, ' ').trim();

            if (text && text !== last.get(region)) {
                window.announcements.push(text);
            }
            last.set(region, text);
        });
    });

    // Screen readers do not announce the initial page, so start after parsing but before the app's script.
    document.addEventListener('readystatechange', () => {
        observer.observe(document, {
            subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: ['hidden'],
        });
    }, { once: true });
}

export const test = base.extend({
    page: async ({ page }, use) => {
        await page.addInitScript(recordAnnouncements);
        await page.goto('/');
        // The script has run once the grid has its single Tab stop.
        await expect(page.locator('[data-city-cell][tabindex="0"]')).toHaveCount(1);
        await use(page);
    },

    city: async ({ page }, use) => {
        await use({
            cell: (row, column) => page.locator(`[data-city-cell][data-row="${row}"][data-col="${column}"]`),
            list: page.locator('[data-city-area-functions-list]'),
            fn: (id) => page.locator(`[data-function-id="${id}"]`),
            preview: (id) => page.locator(`[data-function-preview="${id}"]`),
            impact: page.locator('[data-city-quality-of-life]'),
            closePreview: page.locator('[data-city-qol-close-preview]'),
            press: async (...keys) => {
                for (const key of keys) {
                    await page.keyboard.press(key);
                }
            },
            // Runs the action and waits until the live regions have said every expected message.
            expectAnnounced: async (action, ...messages) => {
                await page.evaluate(() => {
                    window.announcements.length = 0;
                });
                await action();
                for (const message of messages) {
                    await expect.poll(() => page.evaluate(() => window.announcements.join('\n'))).toMatch(message);
                }
            },
        });
    },
});
