import { test as base, expect } from '@playwright/test'
import { createUser } from './artisan.js'

const APP_HOSTS = new Set(['127.0.0.1', 'localhost', '[::1]'])

export async function signIn(page, { email, password }) {
    await page.request.get('/')
    const xsrf = (await page.context().cookies()).find((cookie) => cookie.name === 'XSRF-TOKEN')

    const response = await page.request.post('/login', {
        data: { email, password },
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(xsrf.value) },
        maxRedirects: 0,
    })

    expect(response.status(), `sign-in for ${email}`).toBe(302)
}

export const test = base.extend({
    context: async ({ context }, use) => {
        await context.route('**/*', (route) =>
            APP_HOSTS.has(new URL(route.request().url()).hostname) ? route.fallback() : route.abort('blockedbyclient')
        )
        await use(context)
    },

    page: async ({ page }, use) => {
        const errors = []
        page.on('pageerror', (error) => errors.push(error.message))
        await use(page)
        expect(errors, 'uncaught errors in the page').toEqual([])
    },

    user: async ({}, use) => {
        await use(await createUser())
    },

    unverifiedUser: async ({}, use) => {
        await use(await createUser({ verified: false }))
    },

    signedIn: async ({ page, user }, use) => {
        await signIn(page, user)
        await use(user)
    },
})

export { expect }
