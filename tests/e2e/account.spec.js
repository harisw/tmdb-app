import { randomUUID } from 'node:crypto'
import { test, expect } from './support/fixtures.js'
import { linkInLatestMail } from './support/mailbox.js'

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

    await page.goto(await linkInLatestMail(email, '/email/verify/'))

    await expect(page).toHaveURL('/onboarding')
    await expect(page.getByRole('heading', { name: "Start with what you've loved" })).toBeVisible()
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

test('a member resets a forgotten password from the emailed link', async ({ page, user }) => {
    const newPassword = 'Fresh-Harbor-42-Lights'
    await page.goto('/')
    await page.getByRole('button', { name: 'Login', exact: true }).click()

    const account = page.getByRole('dialog', { name: 'Account' })
    await account.getByLabel('Email').fill(user.email)
    await account.getByRole('button', { name: 'Forgot password?' }).click()
    await expect(account.getByLabel('Email')).toHaveValue(user.email)
    await account.getByRole('button', { name: 'Send reset link' }).click()
    await expect(account.getByRole('status')).toContainText(user.email)

    await page.goto(await linkInLatestMail(user.email, '/reset-password/'))

    await expect(page.getByRole('heading', { name: 'Choose a new password' })).toBeVisible()
    await expect(page.getByLabel('Email')).toHaveValue(user.email)
    await page.getByLabel('New password', { exact: true }).fill(newPassword)
    await page.getByLabel('Confirm new password').fill(newPassword)
    await page.getByRole('button', { name: 'Save new password' }).click()

    await expect(page).toHaveURL('/login')
    await expect(page.getByRole('status')).toHaveText('Your password is updated. Sign in with the new one.')

    await page.getByLabel('Email').fill(user.email)
    await page.getByLabel('Password', { exact: true }).fill(user.password)
    await page.getByRole('button', { name: 'Sign in', exact: true }).click()
    await expect(page.getByText('These credentials do not match our records.')).toBeVisible()

    await page.getByLabel('Password', { exact: true }).fill(newPassword)
    await page.getByRole('button', { name: 'Sign in', exact: true }).click()

    await expect(page).toHaveURL('/')
    await expect(page.getByRole('button', { name: 'Login', exact: true })).toBeHidden()
})

test('an unverified member who signs in is sent a fresh verification link', async ({ page, unverifiedUser }) => {
    await page.goto('/')
    await page.getByRole('button', { name: 'Login', exact: true }).click()

    const account = page.getByRole('dialog', { name: 'Account' })
    await account.getByLabel('Email').fill(unverifiedUser.email)
    await account.getByLabel('Password', { exact: true }).fill(unverifiedUser.password)
    await account.getByLabel('Password', { exact: true }).press('Enter')

    await expect(page).toHaveURL('/email/verify')
    await expect(page.getByRole('heading', { name: 'Check your inbox' })).toBeVisible()
    await expect(page.getByText(unverifiedUser.email)).toBeVisible()

    await page.goto(await linkInLatestMail(unverifiedUser.email, '/email/verify/'))

    await expect(page).toHaveURL('/onboarding')
})
