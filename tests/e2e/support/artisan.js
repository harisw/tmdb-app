import { execFile } from 'node:child_process'
import { promisify } from 'node:util'

const run = promisify(execFile)

export async function artisan(...args) {
    const { stdout } = await run('php', ['artisan', ...args, '--no-interaction'], {
        env: { ...process.env, APP_ENV: 'e2e' },
    })

    return stdout
}

export async function createUser() {
    const output = await artisan('db:seed', '--class=E2eUserSeeder', '--force')
    const line = output.split('\n').find((text) => text.trim().startsWith('{'))

    if (!line) {
        throw new Error(`E2eUserSeeder printed no credentials:\n${output}`)
    }

    return JSON.parse(line)
}
