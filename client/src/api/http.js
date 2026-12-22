export class ApiError extends Error {
    constructor(status, body) {
        super(body?.message ?? `Request failed (${status})`)
        this.status = status
        this.errors = body?.errors ?? {}
    }
}

async function safeFetch(path, options) {
    try {
        return await fetch(path, options)
    } catch (error) {
        if (error.name === 'AbortError') throw error
        console.error('Network request failed:', error)
        throw new ApiError(0, {
            message: 'Connection failed. Please try again.'
        })
    }
}

function xsrfToken() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)
    return match ? decodeURIComponent(match[1]) : null
}

export async function ensureCsrfCookie() {
    const response = await safeFetch('/sanctum/csrf-cookie', {
        credentials: 'include',
        headers: { Accept: 'application/json' }
    })
    if (!response.ok) {
        throw new ApiError(response.status, {
            message: 'Could not refresh the CSRF cookie.'
        })
    }
}

let onUnauthorized = null

export function setUnauthorizedHandler(handler) {
    onUnauthorized = handler
}
let onRateLimited = null

export function setRateLimitedHandler(handler) {
    onRateLimited = handler
}
export async function http(path, { method = 'GET', body, signal, retried = false } = {}) {
    const headers = { Accept: 'application/json' }
    if (body !== undefined) headers['Content-Type'] = 'application/json'
    if (method !== 'GET') {
        if (!xsrfToken()) await ensureCsrfCookie()
        headers['X-XSRF-TOKEN'] = xsrfToken() ?? ''
    }

    const response = await safeFetch(path, {
        method, headers, signal,
        credentials: 'include',
        body: body === undefined ? undefined : JSON.stringify(body),
    })

    if (response.status === 419 && !retried) {
        await ensureCsrfCookie()
        return http(path, { method, body, signal, retried: true })
    }

    if (response.status === 401) onUnauthorized?.()
    if (response.status === 429) {
        onRateLimited?.('Too many requests. Please try again later.')
    }
    if (response.status >= 500) {
        console.error('Server error:', response.status)
        throw new ApiError(response.status, {
            message: 'Something went wrong. Please try again.'
        })
    }
    if (response.status === 204) return null
    const data = await response.json().catch(() => null)
    if (!response.ok) throw new ApiError(response.status, data)
    return data
}