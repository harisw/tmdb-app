import { defineConfig, devices } from '@playwright/test'

const baseURL = 'http://127.0.0.1:8010'
const isCI = Boolean(process.env.CI)

export default defineConfig({
    testDir: './tests/e2e',
    outputDir: './test-results/e2e',
    globalSetup: './tests/e2e/global-setup.js',
    fullyParallel: true,
    forbidOnly: isCI,
    retries: isCI ? 1 : 0,
    workers: isCI ? 2 : 4,
    timeout: 30_000,
    expect: { timeout: 7_500 },
    reporter: isCI
        ? [['github'], ['html', { open: 'never', outputFolder: './playwright-report' }]]
        : [['list'], ['html', { open: 'never', outputFolder: './playwright-report' }]],
    use: {
        baseURL,
        locale: 'en-GB',
        timezoneId: 'UTC',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8010 --no-reload',
        url: `${baseURL}/up`,
        env: { APP_ENV: 'e2e', PHP_CLI_SERVER_WORKERS: '6' },
        reuseExistingServer: !isCI,
        stdout: 'ignore',
        stderr: 'pipe',
        timeout: 60_000,
    },
})
