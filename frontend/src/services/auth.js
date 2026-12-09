import { reactive } from 'vue'
import { apiRequest, clearAuth, getStoredUser, getToken, saveAuth, updateStoredUser } from './api.js'

export const authState = reactive({
  user: getStoredUser(),
  registrationDefaults: null,
  initialized: false,
})

let mePromise = null

export async function fetchMe(force = false) {
  const token = getToken()
  if (!token) {
    authState.user = null
    authState.registrationDefaults = null
    authState.initialized = true
    return null
  }

  if (mePromise && !force) return mePromise

  mePromise = apiRequest('/auth/me')
    .then((res) => {
      const user = res?.data?.user || null
      authState.user = user
      authState.registrationDefaults = res?.data?.registration_defaults || null
      authState.initialized = true
      if (user) updateStoredUser(user)
      return user
    })
    .catch((err) => {
      if (err?.status === 401) {
        clearAuth()
        authState.user = null
        authState.registrationDefaults = null
      }
      authState.initialized = true
      return null
    })
    .finally(() => {
      mePromise = null
    })

  return mePromise
}

export async function loginAccount({ email, password, remember = false }) {
  const res = await apiRequest('/auth/login', {
    method: 'POST',
    body: { email, password },
    skipAuthRedirect: true,
  })
  if (res?.data?.requires_otp) {
    return {
      requiresOtp: true,
      email: res.data.email || email,
      expiresInSeconds: res.data.expires_in_seconds || 300,
      message: res.data.message,
    }
  }
  const token = res?.data?.token
  const user = res?.data?.user
  saveAuth(token, user, remember)
  authState.user = user
  authState.initialized = true
  await fetchMe(true)
  return user
}

export async function verifyOtpAccount({ email, otp, remember = true }) {
  const res = await apiRequest('/auth/verify-otp', {
    method: 'POST',
    body: { email, otp },
    skipAuthRedirect: true,
  })
  const token = res?.data?.token
  const user = res?.data?.user
  saveAuth(token, user, remember)
  authState.user = user
  authState.initialized = true
  await fetchMe(true)
  return user
}

export async function resendOtpAccount({ email }) {
  const res = await apiRequest('/auth/resend-otp', {
    method: 'POST',
    body: { email },
    skipAuthRedirect: true,
  })
  return res?.data
}

export async function registerAccount({ name, email, phone, password, password_confirmation }) {
  const res = await apiRequest('/auth/register', {
    method: 'POST',
    body: { name, email, phone, password, password_confirmation },
    skipAuthRedirect: true,
  })
  return res?.data
}

export async function logoutAccount() {
  try {
    if (getToken()) {
      await apiRequest('/auth/logout', { method: 'POST', skipAuthRedirect: true })
    }
  } catch {
    // Abaikan error jaringan saat logout
  } finally {
    clearAuth()
    authState.user = null
    authState.registrationDefaults = null
    authState.initialized = true
  }
}

export async function updateProfileAccount({ name, phone }) {
  const res = await apiRequest('/account/profile', {
    method: 'PUT',
    body: { name, phone },
  })
  const user = res?.data
  if (user) {
    authState.user = user
    updateStoredUser(user)
  }
  return user
}

export async function changePasswordAccount({ current_password, password, password_confirmation }) {
  return apiRequest('/account/password', {
    method: 'PUT',
    body: { current_password, password, password_confirmation },
  })
}

export function homeRouteForRole(role) {
  if (role === 'super_admin') return '/admin'
  if (role === 'panitia') return '/panitia'
  return '/'
}