import { test, expect } from './support/fixtures.js'
import { provider, providersByTitleCount, title } from './support/catalogue.js'

const COLLAPSED_COUNT = 24
const harborflix = provider('harborflix')

test.describe('the streaming services directory', () => {
    test('lists services with the most titles first and expands to show them all', async ({ page }) => {
        const providers = providersByTitleCount()
        await page.goto('/provider/all')

        const services = page.getByRole('list', { name: 'Streaming services' }).getByRole('link')
        await expect(services).toHaveCount(COLLAPSED_COUNT)
        await expect(services.first()).toHaveAccessibleName(`${providers[0].name} ${providers[0].titles.length} titles`)

        await page.getByRole('button', { name: `Show all ${providers.length} services` }).click()
        await expect(services).toHaveCount(providers.length)

        await page.getByRole('button', { name: 'Show fewer' }).click()
        await expect(services).toHaveCount(COLLAPSED_COUNT)
    })

    test('filters services by name and opens one to browse its titles', async ({ page }) => {
        await page.goto('/provider/all')
        const filter = page.getByRole('searchbox', { name: 'Filter services by name' })
        const services = page.getByRole('list', { name: 'Streaming services' }).getByRole('link')

        await filter.fill('no such service')
        await expect(page.getByText('No service matches “no such service”.')).toBeVisible()

        await filter.fill('harbor')
        await expect(services).toHaveCount(1)
        await services.first().click()

        await expect(page).toHaveURL(`/provider/${harborflix.slug}`)
        const catalogue = page.getByRole('region', { name: harborflix.name }).getByRole('article')
        await expect(catalogue).toHaveCount(harborflix.titles.length)
        for (const slug of harborflix.titles) {
            await expect(catalogue.filter({ hasText: title(slug).name })).toHaveCount(1)
        }
    })
})

test('the top services get a row of their titles', async ({ page }) => {
    await page.goto('/provider/all')

    const row = page.getByRole('region', { name: harborflix.name, exact: true }).getByRole('article')
    await expect(row).toHaveCount(harborflix.titles.length)
    await expect(row.first()).toHaveAccessibleName(title(harborflix.titles[0]).name)
})
