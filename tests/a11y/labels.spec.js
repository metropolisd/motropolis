import { expect, test } from './helpers.js';

test('the page exposes its parts as named regions with headings', async ({ city, page }) => {
    for (const name of ['Stadsgebied', 'Mogelijke functies in gebied', 'Gevolgen voor leefkwaliteit']) {
        await expect(page.getByRole('region', { name, exact: true })).toHaveCount(1);
        await expect(page.getByRole('heading', { name, level: 2, exact: true })).toHaveCount(1);
    }
    await expect(city.impact).toHaveAccessibleDescription(/Stadsscore: 50/);
});

test('the grid exposes rows and cells, each labelled with position and content', async ({ page }) => {
    const grid = page.getByRole('grid', { name: 'Stadsgebied', exact: true });

    await expect(grid).toHaveAccessibleDescription(/3 rijen en 4 kolommen.*pijltjestoetsen.*Enter of spatie.*Escape/);
    await expect(grid.getByRole('row')).toHaveCount(3);
    await expect(grid.getByRole('gridcell')).toHaveCount(12);

    for (let row = 1; row <= 3; row++) {
        for (let column = 1; column <= 4; column++) {
            await expect(grid.getByRole('row').nth(row - 1).getByRole('gridcell').nth(column - 1).getByRole('button'))
                .toHaveAccessibleName(`Rij ${row}, Kolom ${column}: Leeg`);
        }
    }
});

test('selecting an area exposes the selected state on that area only', async ({ city, page }) => {
    await city.cell(1, 1).click();
    await city.cell(2, 2).click();

    await expect(page.getByRole('gridcell', { selected: true })).toHaveCount(1);
    await expect(page.getByRole('grid').getByRole('button', { pressed: true }))
        .toHaveAccessibleName('Rij 2, Kolom 2: Leeg');
});

test('functions form a labelled list with position, description, action and state', async ({ city, page }) => {
    await city.cell(1, 1).click();

    const list = page.getByRole('list', { name: 'Mogelijke functies in gebied' });
    await expect(list).toHaveAccessibleDescription(/Rij 1, Kolom 1 \(Leeg\).*pijl omhoog en omlaag.*Escape/);
    await expect(list.getByRole('listitem')).toHaveCount(2);

    await expect(city.fn('housing')).toHaveAccessibleName(
        'Functie 1 van 2: Wonen. Ruimte voor woningen en woonmilieus. Druk op Enter of spatie om deze functie toe te wijzen.',
    );
    await expect(city.fn('parks')).toHaveAccessibleName(/^Functie 2 van 2: Parken\./);
    await expect(city.preview('housing')).toHaveAccessibleName('Voorbeeld: Wonen toewijzen');
    await expect(list.getByRole('button', { pressed: true })).toHaveCount(0);

    await city.fn('housing').click();
    await expect(list.getByRole('button', { pressed: true })).toHaveAccessibleName(
        /^Functie 1 van 2: Wonen\..*de toewijzing ongedaan te maken\.$/,
    );
    await expect(city.preview('housing')).toHaveAccessibleName('Voorbeeld: Wonen verwijderen');
    await expect(city.cell(1, 1)).toHaveAccessibleName('Rij 1, Kolom 1: Wonen');
});

// Voice control users activate a button by saying the text they see.
test('accessible names contain the visible text', async ({ city, page }) => {
    await city.cell(1, 1).click();
    await city.fn('housing').click();
    await expect(city.fn('housing')).toHaveAttribute('aria-pressed', 'true');
    await city.preview('parks').click();
    await expect(city.closePreview).toBeVisible();

    const buttons = await page.getByRole('button').all();
    expect(buttons).toHaveLength(17); // 12 areas, 2 functions, 2 previews and "Sluit voorbeeld".

    for (const button of buttons) {
        const texts = await button.evaluate((element) => {
            const children = [...element.children].filter((child) => child.ariaHidden !== 'true');

            return (children.length ? children : [element]).map((part) => part.textContent.trim());
        });

        for (const text of texts) {
            await expect(button).toHaveAccessibleName(new RegExp(text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')));
        }
    }
});
