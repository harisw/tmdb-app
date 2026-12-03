import { test, expect } from './support/fixtures.js'
import { similarTo, title } from './support/catalogue.js'

const harbor = title('midnight-harbor')

test('the home page shows popular titles to a guest', async ({ page }) => {
    await page.goto('/')

    const popular = page.getByRole('region', { name: 'Popular now' }).getByRole('article')
    await expect(popular.first()).toHaveAccessibleName(harbor.name)
})

test('the graph starts from a title and draws its neighbours', async ({ page }) => {
    const neighbours = similarTo(harbor.slug)
    await page.goto(`/graph?title_slug=${harbor.slug}`)

    await expect(page.getByRole('heading', { level: 1, name: harbor.name })).toBeVisible()
    await expect(page.getByText(`${neighbours.length + 1} titles · ${neighbours.length} links`)).toBeVisible()
    await expect(page.getByRole('group', { name: `Titles connected to ${harbor.name}` })).toBeVisible()
})
