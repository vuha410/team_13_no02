import { reactive } from 'vue'
import api, { ApiError } from '@/services/api'

// Single endpoint of the session API (final-api/README.md, "API đăng nhập").
const SESSION_URL = '/app/controller/session.php'

/**
 * Signed-in account shared by the router guard, the header and the home pages.
 * account: { id, role: 'admin' | 'user', login_at, ... } or null when signed out.
 * Admin has login_id; user has email, name and avatar.
 */
export const auth = reactive({
  account: null,
  loaded: false,
})

export function homePathFor(role) {
  return role === 'admin' ? '/admin' : '/user'
}

export function clearSession() {
  auth.account = null
  auth.loaded = true
}

/**
 * Ask the server who is signed in (GET). The server is the source of truth,
 * so this runs once on startup and again after a login or logout.
 * A 401/403 means "nobody"; network errors leave `loaded` false so the next
 * navigation retries.
 */
export async function loadSession(force = false) {
  if (auth.loaded && !force) {
    return auth.account
  }
  try {
    const res = await api.get(SESSION_URL, undefined, { skipUnauthorizedHandler: true })
    auth.account = res.data
    auth.loaded = true
  } catch (err) {
    if (err instanceof ApiError && err.isAuthError) {
      clearSession()
    } else {
      auth.account = null
    }
  }
  return auth.account
}

/**
 * Sign in. Rejects with ApiError: 422 (field errors in err.errors),
 * 401 (wrong credentials) or 403 (inactive / locked user). The global
 * unauthorized handler is skipped so the form can show the message in place.
 */
export async function login(loginId, password) {
  const res = await api.post(
    SESSION_URL,
    { login_id: loginId, password },
    { skipUnauthorizedHandler: true },
  )
  auth.account = res.data
  auth.loaded = true
  return res.data
}

/** Show a saved profile (No14) in the header and the home page without asking the server again. */
export function updateAccount({ name, avatar }) {
  if (auth.account) {
    Object.assign(auth.account, { name, avatar })
  }
}

/**
 * Sign out on the server and always drop the local state, even if the
 * request fails, so the UI never shows a signed-in header after Logout.
 */
export async function logout() {
  try {
    await api.delete(SESSION_URL, undefined, { skipUnauthorizedHandler: true })
  } catch {
    // The server session may still exist if the network failed; the next
    // loadSession() call will reflect the real state.
  } finally {
    clearSession()
  }
}
