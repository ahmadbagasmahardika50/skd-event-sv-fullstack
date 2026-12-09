const TOKEN_KEY = 'sv_event_token'
const USER_KEY = 'sv_event_user'

const API_BASE = (import.meta.env.VITE_API_BASE_URL || '/api').replace(/\/$/, '')

export function getToken() {
  return localStorage.getItem(TOKEN_KEY) || sessionStorage.getItem(TOKEN_KEY) || ''
}

export function getStoredUser() {
  const raw = localStorage.getItem(USER_KEY) || sessionStorage.getItem(USER_KEY)
  if (!raw) return null
  try {
    return JSON.parse(raw)
  } catch {
    return null
  }
}

export function saveAuth(token, user, remember = null) {
  const useLocal =
    remember !== null
      ? Boolean(remember)
      : Boolean(localStorage.getItem(TOKEN_KEY) || !sessionStorage.getItem(TOKEN_KEY))

  clearAuth()

  const storage = useLocal ? localStorage : sessionStorage
  if (token) storage.setItem(TOKEN_KEY, token)
  if (user) storage.setItem(USER_KEY, JSON.stringify(user))
}

export function updateStoredUser(user) {
  if (localStorage.getItem(TOKEN_KEY)) {
    localStorage.setItem(USER_KEY, JSON.stringify(user))
  } else if (sessionStorage.getItem(TOKEN_KEY)) {
    sessionStorage.setItem(USER_KEY, JSON.stringify(user))
  }
}

export function clearAuth() {
  localStorage.removeItem(TOKEN_KEY)
  localStorage.removeItem(USER_KEY)
  sessionStorage.removeItem(TOKEN_KEY)
  sessionStorage.removeItem(USER_KEY)
  // Bersihkan sisa key lama agar tidak ada data mock frontend yang tertinggal
  localStorage.removeItem('userAktif')
  localStorage.removeItem('daftarAkunSV')
  localStorage.removeItem('daftarTiket')
}

export class ApiError extends Error {
  constructor(message, { status = 500, code = 'SERVER_ERROR', details = null } = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = code
    this.details = details
  }
}

export function extractErrorMessage(err, fallback = 'Terjadi kesalahan. Silakan coba lagi.') {
  if (!err) return fallback
  if (err.details && typeof err.details === 'object') {
    const firstList = Object.values(err.details).find((v) => Array.isArray(v) && v.length > 0)
    if (firstList) return firstList[0]
  }
  return err.message || fallback
}

export async function apiRequest(path, options = {}) {
  const { method = 'GET', body = undefined, headers = {}, params = null, skipAuthRedirect = false } = options

  let url = `${API_BASE}${path.startsWith('/') ? path : `/${path}`}`
  if (params && typeof params === 'object') {
    const qs = new URLSearchParams()
    Object.entries(params).forEach(([k, v]) => {
      if (v !== undefined && v !== null && v !== '') {
        qs.append(k, String(v))
      }
    })
    const queryStr = qs.toString()
    if (queryStr) url += `?${queryStr}`
  }

  const reqHeaders = {
    Accept: 'application/json',
    ...headers,
  }

  const token = getToken()
  if (token) {
    reqHeaders.Authorization = `Bearer ${token}`
  }

  let finalBody = body
  if (body !== undefined && body !== null && !(body instanceof FormData) && typeof body !== 'string') {
    reqHeaders['Content-Type'] = 'application/json'
    finalBody = JSON.stringify(body)
  }

  const res = await fetch(url, {
    method,
    headers: reqHeaders,
    body: finalBody,
  })

  let payload = null
  const contentType = res.headers.get('content-type') || ''
  if (contentType.includes('application/json')) {
    payload = await res.json().catch(() => null)
  }

  if (!res.ok) {
    const code = payload?.error?.code || (res.status === 401 ? 'UNAUTHORIZED' : res.status === 403 ? 'FORBIDDEN' : res.status === 404 ? 'NOT_FOUND' : res.status === 429 ? 'TOO_MANY_REQUESTS' : 'HTTP_ERROR')
    const message = payload?.error?.message || payload?.message || `Permintaan gagal (${res.status}).`
    const details = payload?.error?.details || payload?.errors || null

    if (res.status === 401 && !skipAuthRedirect) {
      clearAuth()
    }

    throw new ApiError(message, { status: res.status, code, details })
  }

  return payload
}