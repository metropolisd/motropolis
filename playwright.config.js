import { defineConfig, devices } from '@playwright/test';

const port = Number(process.env.A11Y_PORT ?? 8010);

// Accessibility checks that need a real browser: focus order, focus visibility and contrast.
export default defineConfig({
    testDir: 'tests/a11y',
    forbidOnly: Boolean(process.env.CI),
    reporter: 'list',
    use: {
        baseURL: `http://127.0.0.1:${port}`,
        trace: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: devices['Desktop Chrome'] }],
    webServer: {
        // --no-reload passes the variables below on to the PHP server.
        command: `php artisan serve --host=127.0.0.1 --port=${port} --no-reload`,
        url: `http://127.0.0.1:${port}`,
        // Independent of the local .env and database.
        env: { APP_LOCALE: 'nl', SESSION_DRIVER: 'file', CACHE_STORE: 'file' },
    },
});
