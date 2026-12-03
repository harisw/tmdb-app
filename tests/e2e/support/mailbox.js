import { readFile } from 'node:fs/promises'
import { expect } from '@playwright/test'

const MAIL_LOG = new URL('../../../storage/logs/mail.log', import.meta.url)
const LOG_ENTRY_START = /^(?=\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\])/m
const URL_PATTERN = /https?:\/\/[^\s"'<>]+/g

async function latestMailTo(email) {
    const log = await readFile(MAIL_LOG, 'utf8').catch(() => '')

    return log
        .split(LOG_ENTRY_START)
        .filter((entry) => entry.split('\n').some((line) => line.startsWith('To:') && line.includes(email)))
        .at(-1)
}

export async function linkInLatestMail(email, path) {
    let link

    await expect
        .poll(
            async () => {
                link = (await latestMailTo(email))
                    ?.match(URL_PATTERN)
                    ?.find((url) => url.includes(path))
                    ?.replaceAll('&amp;', '&')
                return link
            },
            { message: `a mail to ${email} linking to ${path}` }
        )
        .toBeTruthy()

    return link
}
