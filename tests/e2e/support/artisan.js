import { execFile } from 'node:child_process'
import { promisify } from 'node:util'

const run = promisify(execFile)

export async function artisan(...args) {
    const { stdout } = await run('php', ['artisan', ...args, '--no-interaction'], {
        env: { ...process.env, APP_ENV: 'e2e' },
    })

    return stdout
}

export async function createUser({ verified = true } = {}) {
    const seeder = verified ? 'E2eUserSeeder' : 'E2eUnverifiedUserSeeder'
    const output = await artisan('db:seed', `--class=${seeder}`, '--force')
    const line = output.split('\n').find((text) => text.trim().startsWith('{'))

    if (!line) {
        throw new Error(`${seeder} printed no credentials:\n${output}`)
    }

    return JSON.parse(line)
}
