import { test, expect } from './support/fixtures.js'
import { title } from './support/catalogue.js'

const poster = (page, slug) => page.getByRole('button', { name: new RegExp(`^${title(slug).name}\\b`) })
const firstRoundPicks = ['midnight-harbor', 'paper-moons']
const laterPick = 'harbor-lights'

test('onboarding turns a member’s picks into a personalised home', async ({ page, signedIn }) => {
    await page.goto('/')
    await page.getByRole('link', { name: 'Pick your favourites' }).click()

    await expect(page.getByRole('heading', { name: "Start with what you've loved" })).toBeVisible()
    await expect(page.getByRole('button', { name: 'Pick 3 more' })).toBeDisabled()

    for (const slug of firstRoundPicks) {
        await poster(page, slug).click()
        await expect(poster(page, slug)).toHaveAttribute('aria-pressed', 'true')
    }
    await expect(page.getByRole('button', { name: 'Pick 1 more' })).toBeDisabled()

    await page.getByRole('button', { name: 'Show me others' }).click()
    await poster(page, laterPick).click()
    await expect(page.getByText(/^3 of \d+ picked$/).filter({ visible: true })).toBeVisible()

    await page.getByRole('button', { name: 'Build my home' }).click()

    await expect(page).toHaveURL('/')
    const feed = page.getByRole('region', { name: 'Picked for you' })
    await expect(feed.getByRole('article').first()).toBeVisible()
    for (const slug of [...firstRoundPicks, laterPick]) {
        await expect(feed.getByRole('article', { name: title(slug).name })).toHaveCount(0)
    }
    await expect(page.getByRole('link', { name: 'Pick your favourites' })).toBeHidden()
})

test('a member can skip onboarding and keep the popular home', async ({ page, signedIn }) => {
    await page.goto('/onboarding')

    await page.getByRole('link', { name: 'Skip for now' }).click()

    await expect(page).toHaveURL('/')
    await expect(page.getByRole('region', { name: 'Popular now' })).toBeVisible()
    await expect(page.getByRole('link', { name: 'Pick your favourites' })).toBeVisible()
})
