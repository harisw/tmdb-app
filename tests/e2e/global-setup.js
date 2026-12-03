import { artisan } from './support/artisan.js'

export default async function globalSetup() {
    await artisan('migrate', '--force')
    await artisan('db:seed', '--class=E2eSeeder', '--force')
}
