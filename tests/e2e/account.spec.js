import { randomUUID } from 'node:crypto'
import { test, expect } from './support/fixtures.js'

test('a guest registers with the country suggested from their IP address', async ({ page }) => {
    await page.route('https://ipapi.co/json/', (route) => route.fulfill({ json: { country_code: 'DE' } }))
    const email = `e2e-register-${randomUUID()}@example.test`
    await page.goto('/')

    await page.getByRole('button', { name: 'Register', exact: true }).click()
    const account = page.getByRole('dialog', { name: 'Account' })
    await expect(account.getByLabel('Default Country')).toHaveValue('Germany')

    await account.getByLabel('Email').fill(email)
    await account.getByLabel('Password', { exact: true }).fill('Correct-Horse-9-Battery')
    await account.getByLabel('Confirm Password').fill('Correct-Horse-9-Battery')
    await account.getByRole('button', { name: 'Create account' }).click()

    await expect(page).toHaveURL('/email/verify')
    await expect(page.getByRole('heading', { name: 'Check your inbox' })).toBeVisible()
    await expect(page.getByText(email)).toBeVisible()
})

test('a member signs in from the navbar and stays signed in', async ({ page, user }) => {
    await page.goto('/')
    await page.getByRole('button', { name: 'Login', exact: true }).click()

    const account = page.getByRole('dialog', { name: 'Account' })
    await account.getByLabel('Email').fill(user.email)
    await account.getByLabel('Password', { exact: true }).fill('not-the-password')
    await account.getByLabel('Password', { exact: true }).press('Enter')
    await expect(account.getByText('These credentials do not match our records.')).toBeVisible()

    await account.getByLabel('Password', { exact: true }).fill(user.password)
    await account.getByLabel('Password', { exact: true }).press('Enter')

    await expect(account).toBeHidden()
    await expect(page.getByRole('button', { name: 'Login', exact: true })).toBeHidden()

    await page.reload()
    await expect(page.getByRole('button', { name: 'Login', exact: true })).toBeHidden()
})
