import { expect, test } from './helpers.js';

test('nothing is announced before the planner does something', async ({ city, page }) => {
    await city.press('Tab', 'ArrowRight');
    await expect(city.cell(1, 2)).toBeFocused();
    expect(await page.evaluate(() => window.announcements)).toEqual([]);
});

test('selecting an area announces its position, content and functions', async ({ city }) => {
    await city.press('Tab');
    await city.expectAnnounced(
        () => city.press('Enter'),
        /^Geselecteerd: Rij 1, Kolom 1 \(Leeg\)$/m,
        /Rij 1, Kolom 1, Leeg: 2 functies beschikbaar \(Wonen, Parken\)/,
    );
});

test('selecting an area without functions says so', async ({ city }) => {
    await city.press('Tab', 'End');
    await city.expectAnnounced(() => city.press('Enter'), /Rij 1, Kolom 4, Leeg: geen functies/);
});

for (const [from, keys] of [['the grid', []], ['the function list', ['Tab', 'ArrowDown']]]) {
    test(`clearing the selection from ${from} is announced`, async ({ city }) => {
        await city.press('Tab', 'Enter', ...keys);
        await city.expectAnnounced(
            () => city.press('Escape'),
            /^Geen gebied geselecteerd$/m,
            /Selectie opgeheven/,
        );
    });
}

test('assigning, replacing and removing a function announce the action and its effect', async ({ city }) => {
    await city.press('Tab', 'Enter', 'Tab', 'ArrowDown');

    await city.expectAnnounced(
        () => city.press('Enter'),
        /^Geselecteerd: Rij 1, Kolom 1 \(Wonen\)$/m,
        /^Rij 1, Kolom 1: Wonen toegewezen\. De leefkwaliteit is gestegen \(\+2 punten\)\. De stadsscore gaat van 50 naar 52\./m,
    );
    await city.press('ArrowDown');
    await city.expectAnnounced(
        () => city.press('Enter'),
        /^Rij 1, Kolom 1: Parken toegewezen\. De leefkwaliteit is gestegen \(\+3 punten\)\. De stadsscore gaat van 52 naar 55\./m,
    );
    await city.expectAnnounced(
        () => city.press('Enter'),
        /^Geselecteerd: Rij 1, Kolom 1 \(Leeg\)$/m,
        /^Rij 1, Kolom 1: Parken verwijderd\. De leefkwaliteit is gedaald \(-5 punten\)\. De stadsscore gaat van 55 naar 50\./m,
    );
});

test('a preview is announced as a preview', async ({ city }) => {
    await city.press('Tab', 'Enter', 'Tab', 'ArrowDown', 'ArrowRight');
    await city.expectAnnounced(
        () => city.press('Enter'),
        /^Voorbeeld: Rij 1, Kolom 1, Wonen toewijzen\. De leefkwaliteit zou stijgen \(\+2 punten\)\. De stadsscore zou van 50 naar 52 gaan\.$/m,
    );
});

test('a failed calculation is announced every time', async ({ city, page }) => {
    await page.route('**/quality-of-life/assignment', (route) => route.abort());
    await city.press('Tab', 'Enter', 'Tab', 'ArrowDown');

    for (let attempt = 0; attempt < 2; attempt++) {
        await city.expectAnnounced(
            () => city.press('Enter'),
            /^Rij 1, Kolom 1: Leefkwaliteit kon niet worden berekend\. Controleer je verbinding/m,
        );
    }
});
