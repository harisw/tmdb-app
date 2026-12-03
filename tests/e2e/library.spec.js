import { signIn, test, expect } from './support/fixtures.js'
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

test('a guest who tries to like a title is asked to sign in for that title', async ({ page }) => {
    await page.goto('/genre/drama')
    const card = page.getByRole('article', { name: harbor.name })

    await card.hover()
    await card.getByRole('button', { name: 'Like', exact: true }).click()

    const pitch = page.getByRole('dialog', { name: `Save ${harbor.name} to your likes` })
    await expect(pitch).toContainText('every title you like moves your home page closer to your taste')
    await expect(pitch.getByLabel('Email')).toBeVisible()
    await expect(card.getByRole('button', { name: 'Like', exact: true })).toHaveAttribute('aria-pressed', 'false')
})

test('an unverified member who tries to like a title is sent to verify their email', async ({
    page,
    unverifiedUser,
}) => {
    await signIn(page, unverifiedUser)
    await page.goto('/genre/drama')
    const card = page.getByRole('article', { name: harbor.name })

    await card.hover()
    await card.getByRole('button', { name: 'Like', exact: true }).click()

    await expect(page).toHaveURL('/email/verify')
    await expect(page.getByRole('heading', { name: 'Check your inbox' })).toBeVisible()
})
