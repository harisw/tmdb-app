import axios from 'axios'

export { HttpStatusCode } from 'axios'

export async function fetchTitle(id) {
    const { data } = await axios.get(`/title/${id}`)
    return data.title
}

export async function fetchSimilarTitles(id) {
    const { data } = await axios.get(`/title/${id}/similar`)
    return data.titles ?? []
}

export async function fetchGraphNeighbours(slug) {
    const { data } = await axios.get('/graph/neighbors', { params: { title_slug: slug } })
    return data
}

export async function searchTitles(q) {
    const { data } = await axios.get('/search', { params: { q } })
    return { results: data.results ?? [], hasMore: Boolean(data.hasMore) }
}

export async function askAboutResults(filters) {
    const { data } = await axios.get('/search/answer', { params: filters })
    return data.picks
}

export async function recordTitleEvent(payload) {
    const { data } = await axios.post('/user/title/event', payload)
    return data.data
}
