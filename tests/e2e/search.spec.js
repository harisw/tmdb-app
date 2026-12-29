import { test, expect } from './support/fixtures.js'
import { fillerTitles, similarTo, title, titlesInGenre } from './support/catalogue.js'

test('quick search opens a title with the titles similar to it', async ({ page }) => {
    const harbor = title('midnight-harbor')
    await page.goto('/')

    await page.getByRole('searchbox', { name: 'Search a title or describe a mood' }).fill('harbor')
    await page.getByRole('list', { name: 'Search results' }).getByRole('button', { name: harbor.name }).click()

    const details = page.getByRole('dialog', { name: harbor.name })
    await expect(details.getByRole('heading', { name: 'More Like This' })).toBeVisible()
    for (const similar of similarTo(harbor.slug)) {
        await expect(details.getByRole('button', { name: similar.name })).toBeVisible()
    }

    await page.keyboard.press('Escape')
    await expect(details).toBeHidden()
})

test('“See all results” continues a quick search on the full results page', async ({ page }) => {
    await page.goto('/')

    await page.getByRole('searchbox', { name: 'Search a title or describe a mood' }).fill('reel')
    await page.getByRole('link', { name: 'See all results' }).click()

    await expect(page).toHaveURL(/\/search-all\?q=reel/)
    await expect(page.getByRole('heading', { name: 'Results' })).toBeVisible()
    await expect(page.getByRole('article')).toHaveCount(fillerTitles.length)
})

test('the search page narrows its results to the genres picked', async ({ page }) => {
    const picked = [...titlesInGenre('comedy'), ...titlesInGenre('mystery')]
    await page.goto('/search-all')

    await page.getByLabel('Genre', { exact: true }).click()
    await page.getByRole('checkbox', { name: 'Comedy' }).click()
    await page.getByRole('checkbox', { name: 'Mystery' }).click()
    await page.keyboard.press('Escape')
    await page.getByRole('button', { name: 'Search', exact: true }).click()

    await expect(page.getByRole('article')).toHaveCount(picked.length)
    for (const { name } of picked) {
        await expect(page.getByRole('article', { name })).toBeVisible()
    }
})

test('a guest asks for picks on the home page and opens one', async ({ page }) => {
    const harbor = title('midnight-harbor')
    const reason = 'It is set in a harbor at midnight.'
    await page.route('**/search/answer?*', async (route) => {
        const response = await page.request.get('/search', { params: { q: harbor.name } })
        const { results } = await response.json()
        await route.fulfill({ json: { picks: [{ title: results.find(({ slug }) => slug === harbor.slug), reason }] } })
    })
    await page.goto('/')

    await page.getByRole('searchbox', { name: 'Search a title or describe a mood' }).fill('a mystery by the sea')
    await page.getByRole('button', { name: 'Get picks' }).click()

    const picks = page.getByRole('region', { name: 'Picks for “a mystery by the sea”' })
    await expect(picks.getByText(reason)).toBeVisible()
    await picks.getByRole('button', { name: harbor.name }).click()
    await expect(page.getByRole('dialog', { name: harbor.name })).toBeVisible()
})
