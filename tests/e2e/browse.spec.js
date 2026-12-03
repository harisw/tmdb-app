import { test, expect } from './support/fixtures.js'
import { newestInGenre, tagCount, title, titlesInGenre } from './support/catalogue.js'

test.describe('browsing a genre', () => {
    test('lists the most popular titles first and loads the rest on scroll', async ({ page }) => {
        await page.goto('/genre/drama')

        const titles = page.getByRole('region', { name: 'Drama' }).getByRole('article')
        await expect(titles).toHaveCount(30)
        await expect(titles.first()).toHaveAccessibleName(title('midnight-harbor').name)

        await titles.last().scrollIntoViewIfNeeded()

        await expect(titles).toHaveCount(titlesInGenre('drama').length)
        await expect(page.getByText('No more results')).toBeVisible()
    })

    test('re-sorts by newest release', async ({ page }) => {
        await page.goto('/genre/drama')

        const sort = page.getByRole('group', { name: 'Sort titles' })
        await sort.getByRole('button', { name: 'Newest release' }).click()

        await expect(sort.getByRole('button', { name: 'Newest release' })).toHaveAttribute('aria-pressed', 'true')
        await expect(page).toHaveURL(/sort=newest/)
        await expect(page.getByRole('region', { name: 'Drama' }).getByRole('article').first()).toHaveAccessibleName(
            newestInGenre('drama').name
        )
    })
})

test('a guest’s Film/TV choice filters every list and survives a reload', async ({ page }) => {
    await page.goto('/genre/drama')

    const titleType = page.getByRole('group', { name: 'Title type' })
    const titles = page.getByRole('region', { name: 'Drama' }).getByRole('article')
    const tvDramas = titlesInGenre('drama', 'tv')

    await titleType.getByRole('button', { name: 'TV', exact: true }).click()

    await expect(titleType.getByRole('button', { name: 'TV', exact: true })).toHaveAttribute('aria-pressed', 'true')
    await expect(titles).toHaveCount(tvDramas.length)
    for (const show of tvDramas) {
        await expect(titles.filter({ has: page.getByText(show.name, { exact: true }) })).toHaveCount(1)
    }

    await page.reload()

    await expect(titleType.getByRole('button', { name: 'TV', exact: true })).toHaveAttribute('aria-pressed', 'true')
    await expect(titles).toHaveCount(tvDramas.length)
})

test('the tags page loads more tags until none are left', async ({ page }) => {
    await page.goto('/tags')

    const tags = page.getByRole('list', { name: 'Tags' }).getByRole('listitem')
    await expect(tags).toHaveCount(50)

    await page.getByRole('button', { name: 'Load more tags' }).click()

    await expect(tags).toHaveCount(tagCount)
    await expect(page.getByRole('button', { name: 'Load more tags' })).toBeHidden()
})
