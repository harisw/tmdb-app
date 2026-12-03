import { readFileSync } from 'node:fs'

const catalogue = JSON.parse(readFileSync(new URL('../fixtures/catalogue.json', import.meta.url), 'utf8'))

const fillers = Array.from({ length: catalogue.fillerTitles.count }, (_, index) => ({
    name: `${catalogue.fillerTitles.name} ${String(index + 1).padStart(2, '0')}`,
    type: catalogue.fillerTitles.type,
    genres: [catalogue.fillerTitles.genre],
}))

const allTitles = [...catalogue.titles, ...fillers]

export function title(slug) {
    return catalogue.titles.find((entry) => entry.slug === slug)
}

export function titlesInGenre(slug, type = null) {
    return allTitles.filter((entry) => entry.genres.includes(slug) && (type === null || entry.type === type))
}

export function newestInGenre(slug) {
    return titlesInGenre(slug)
        .filter((entry) => entry.releaseDate)
        .sort((a, b) => b.releaseDate.localeCompare(a.releaseDate))[0]
}

export function similarTo(slug) {
    return catalogue.similarities[slug].map(title)
}

export function providersByTitleCount() {
    const fillerProviders = Array.from({ length: catalogue.fillerProviders.count }, (_, index) => ({
        name: `${catalogue.fillerProviders.name} ${String(index + 1).padStart(2, '0')}`,
        titles: [fillers[index % fillers.length].name],
    }))

    return [...catalogue.providers, ...fillerProviders].sort(
        (a, b) => b.titles.length - a.titles.length || a.name.localeCompare(b.name)
    )
}

export function provider(slug) {
    return catalogue.providers.find((entry) => entry.slug === slug)
}

export const fillerTitles = fillers
export const tagCount = catalogue.keywords.length + catalogue.fillerKeywords.count
