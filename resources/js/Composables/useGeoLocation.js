import { usePage } from '@inertiajs/vue3'

let ipCountry = null

function countryFromIp() {
    ipCountry ??= fetch('https://ipapi.co/json/')
        .then((response) => response.json())
        .then((data) => data.country_code ?? null)
        .catch(() => null)

    return ipCountry
}

export function useGeoLocation() {
    const page = usePage()

    async function prefillCountry(form) {
        if (form.country) {
            return
        }

        const suggestion = page.props.viewer?.country || (await countryFromIp())

        if (suggestion && !form.country) {
            form.country = suggestion
        }
    }

    return { prefillCountry }
}
