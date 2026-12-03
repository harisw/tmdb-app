import { test, expect } from './support/fixtures.js'
import { title } from './support/catalogue.js'

const harbor = title('midnight-harbor')

test('liking and rating a title adds it to the Liked list', async ({ page, signedIn }) => {
    await page.goto('/genre/drama')
    const card = page.getByRole('article', { name: harbor.name })

    await card.hover()
    await card.getByRole('button', { name: 'Like', exact: true }).click()

    const rating = page.getByRole('dialog', { name: 'Rate this title' })
    await rating.getByRole('button', { name: '8 of 10 stars' }).click()
    const saved = page.waitForResponse((response) => response.url().endsWith('/user/title/event') && response.ok())
    await rating.getByRole('button', { name: 'Save rating' }).click()
    await saved

    await expect(card.getByRole('button', { name: 'Unlike' })).toHaveAttribute('aria-pressed', 'true')

    await page.goto('/user/titles/liked')
    await expect(
        page.getByRole('region', { name: 'Liked Titles' }).getByRole('article', { name: harbor.name })
    ).toBeVisible()
})

test('avoiding a tag hides the titles carrying it', async ({ page, signedIn }) => {
    const drama = page.getByRole('region', { name: 'Drama' })
    await page.goto('/genre/drama')
    await expect(drama.getByRole('article', { name: harbor.name })).toBeVisible()

    await page.goto('/settings')
    await page.getByRole('combobox', { name: 'Search tags to avoid' }).fill('haunted')
    const saved = page.waitForResponse(
        (response) =>
            response.request().method() === 'POST' &&
            response.url().endsWith('/settings/avoided-tags/haunted-lighthouse') &&
            response.status() < 400
    )
    await page.getByRole('option', { name: /Haunted lighthouse/ }).click()
    await saved
    await expect(page.getByRole('list', { name: 'Avoided tags' })).toContainText('Haunted lighthouse')

    await page.goto('/genre/drama')
    await expect(drama.getByRole('article').first()).toBeVisible()
    await expect(drama.getByRole('article', { name: harbor.name })).toHaveCount(0)
})
