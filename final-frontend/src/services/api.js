const DEFAULT_BASE_URL = '/final-api'
const DEFAULT_TIMEOUT_MS = 15000

const AUTH_ERROR_CODES = new Set([401, 403, 'UNAUTHORIZED', 'UNAUTHENTICATED', 'FORBIDDEN'])

let unauthorizedHandler = null

/**
 * Standardized API error thrown/rejected by the unified API client.
 */
export class ApiError extends Error {
  /**
   * @param {Object} options
   * @param {number} [options.status=0] - HTTP status code (0 for network/timeout errors)
   * @param {number|string} [options.code=0] - Backend error code or HTTP status
   * @param {string} [options.message='Request failed.'] - Human-readable error message
   * @param {Object|Array} [options.errors={}] - Field-level validation errors
   * @param {*} [options.data=null] - Optional payload returned with the error
   * @param {boolean} [options.isNetworkError=false] - True for network, timeout, or invalid JSON failures
   * @param {boolean} [options.isAuthError=false] - True for 401/403 or auth error codes
   */
  constructor({
    status = 0,
    code = 0,
    message = 'Request failed.',
    errors = {},
    data = null,
    isNetworkError = false,
    isAuthError = false,
  } = {}) {
    super(message)
    this.name = 'ApiError'
    this.success = false
    this.status = status
    this.code = code
    this.errors = errors ?? {}
    this.data = data
    this.isNetworkError = isNetworkError
    this.isAuthError = isAuthError
  }
}

const AVATAR_MAX_BYTES = 2 * 1024 * 1024

/**
 * True when a request failed because the avatar is larger than the whole body PHP accepts
 * (post_max_size). `php -S` answers 413 before the API runs, so the response has no CORS
 * headers and the browser reports a network error instead of the status.
 *
 * @param {*} err
 * @param {File|null} file
 * @returns {boolean}
 */
export function isAvatarTooLarge(err, file) {
  return err instanceof ApiError && Boolean(file) && file.size > AVATAR_MAX_BYTES && (err.status === 413 || err.isNetworkError)
}

/**
 * Register a global callback invoked when an authentication/authorization error occurs.
 * Useful for wiring Vue Router redirects to Login without coupling api.js to the router.
 *
 * @param {((error: ApiError) => void) | null} handler
 */
export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = typeof handler === 'function' ? handler : null
}

/**
 * Resolve the configured API base URL from Vite environment variables.
 *
 * @returns {string}
 */
export function getApiBaseUrl() {
  const raw = import.meta.env?.VITE_API_BASE_URL || DEFAULT_BASE_URL
  return String(raw).trim().replace(/\/+$/, '')
}

/**
 * Build a full request URL with serialized query parameters.
 * Skips null/undefined values and serializes arrays using PHP-compatible `key[]` notation.
 *
 * @param {string} path
 * @param {Record<string, any>} [params]
 * @returns {string}
 */
function buildUrl(path, params) {
  const isAbsolute = /^https?:\/\//i.test(path)
  const normalizedPath = isAbsolute ? path : `/${String(path).replace(/^\/+/, '')}`
  const baseUrl = isAbsolute ? '' : getApiBaseUrl()
  const rawUrl = `${baseUrl}${normalizedPath}`

  if (!params || typeof params !== 'object') {
    return rawUrl
  }

  const [pathname, existingQuery = ''] = rawUrl.split('?')
  const searchParams = new URLSearchParams(existingQuery)

  for (const [key, value] of Object.entries(params)) {
    if (value === undefined || value === null) {
      continue
    }

    if (Array.isArray(value)) {
      const arrayKey = key.endsWith('[]') ? key : `${key}[]`
      for (const item of value) {
        if (item !== undefined && item !== null) {
          searchParams.append(arrayKey, String(item))
        }
      }
      continue
    }

    searchParams.set(key, String(value))
  }

  const queryString = searchParams.toString()
  return queryString ? `${pathname}?${queryString}` : pathname
}

/**
 * Determine whether a body value should be passed directly to fetch without JSON serialization.
 *
 * @param {*} body
 * @returns {boolean}
 */
function isRawBody(body) {
  return (
    body instanceof FormData ||
    body instanceof Blob ||
    body instanceof ArrayBuffer ||
    ArrayBuffer.isView(body) ||
    body instanceof URLSearchParams ||
    typeof body === 'string'
  )
}

/**
 * Check if a status or backend code represents an authentication/authorization failure.
 *
 * @param {number} status
 * @param {number|string} code
 * @returns {boolean}
 */
function checkIsAuthError(status, code) {
  return (
    status === 401 ||
    status === 403 ||
    AUTH_ERROR_CODES.has(code) ||
    (typeof code === 'string' && AUTH_ERROR_CODES.has(code.toUpperCase()))
  )
}

/**
 * Core HTTP request helper built on native fetch.
 *
 * @param {string} method - HTTP method (GET, POST, PUT, DELETE, etc.)
 * @param {string} path - Endpoint path relative to VITE_API_BASE_URL
 * @param {Object} [options={}]
 * @param {Record<string, any>} [options.params] - Query parameters
 * @param {*} [options.body] - Request payload (plain objects are JSON-serialized; FormData is preserved)
 * @param {Record<string, string>} [options.headers] - Additional request headers
 * @param {number} [options.timeout=15000] - Request timeout in milliseconds
 * @param {AbortSignal} [options.signal] - Optional external AbortSignal
 * @param {boolean} [options.skipUnauthorizedHandler=false] - Skip invoking the global 401/403 handler
 * @returns {Promise<{ success: true, code: number|string, message: string, data: any, errors: Object }>}
 */
export async function request(method, path, options = {}) {
  const {
    params,
    body,
    headers: customHeaders = {},
    timeout = DEFAULT_TIMEOUT_MS,
    signal: externalSignal,
    skipUnauthorizedHandler = false,
    ...fetchOptions
  } = options

  const url = buildUrl(path, params)
  const headers = {
    Accept: 'application/json',
    ...customHeaders,
  }

  const upperMethod = String(method || 'GET').toUpperCase()
  let serializedBody

  if (body !== undefined && body !== null && upperMethod !== 'GET' && upperMethod !== 'HEAD') {
    if (isRawBody(body)) {
      serializedBody = body
      // Let the browser set the multipart boundary when sending FormData.
      if (body instanceof FormData) {
        delete headers['Content-Type']
        delete headers['content-type']
      }
    } else {
      serializedBody = JSON.stringify(body)
      if (!headers['Content-Type'] && !headers['content-type']) {
        headers['Content-Type'] = 'application/json'
      }
    }
  }

  const controller = new AbortController()
  let timedOut = false
  let timeoutId = null

  const onExternalAbort = () => controller.abort()
  if (externalSignal) {
    if (externalSignal.aborted) {
      controller.abort()
    } else {
      externalSignal.addEventListener('abort', onExternalAbort, { once: true })
    }
  }

  if (timeout > 0) {
    timeoutId = setTimeout(() => {
      timedOut = true
      controller.abort()
    }, timeout)
  }

  let response
  try {
    response = await fetch(url, {
      ...fetchOptions,
      method: upperMethod,
      headers,
      body: serializedBody,
      credentials: fetchOptions.credentials ?? 'include',
      signal: controller.signal,
    })
  } catch (err) {
    const isAbort = err?.name === 'AbortError'
    throw new ApiError({
      status: 0,
      code: timedOut ? 'TIMEOUT_ERROR' : isAbort ? 'ABORTED' : 'NETWORK_ERROR',
      message: timedOut
        ? 'The request timed out. Please try again.'
        : isAbort
          ? 'The request was cancelled.'
          : 'Unable to reach the server. Please check your connection and API URL.',
      isNetworkError: true,
    })
  } finally {
    if (timeoutId !== null) {
      clearTimeout(timeoutId)
    }
    if (externalSignal) {
      externalSignal.removeEventListener('abort', onExternalAbort)
    }
  }

  if (response.status === 204) {
    return {
      success: true,
      code: 204,
      message: 'No Content',
      data: null,
      errors: {},
    }
  }

  const status = response.status
  let payload = null
  const rawText = await response.text()

  if (!rawText) {
    const isAuthError = checkIsAuthError(status, status)
    const apiError = new ApiError({
      status,
      code: response.ok ? 'INVALID_CONTRACT' : status,
      message: response.ok
        ? 'Received an empty response body from the server.'
        : `HTTP ${status}: ${response.statusText || 'Request failed.'}`,
      isNetworkError: false,
      isAuthError,
    })

    if (isAuthError && !skipUnauthorizedHandler && unauthorizedHandler) {
      unauthorizedHandler(apiError)
    }
    throw apiError
  }

  try {
    payload = JSON.parse(rawText)
  } catch {
    const isAuthError = checkIsAuthError(status, status)
    const apiError = new ApiError({
      status,
      code: response.ok ? 'INVALID_JSON' : status,
      message: response.ok
        ? 'Received an invalid JSON response from the server.'
        : `HTTP ${status}: ${response.statusText || 'Server error'}`,
      isNetworkError: false,
      isAuthError,
    })

    if (isAuthError && !skipUnauthorizedHandler && unauthorizedHandler) {
      unauthorizedHandler(apiError)
    }
    throw apiError
  }

  const isObjectPayload = typeof payload === 'object' && payload !== null && !Array.isArray(payload)
  const envelope = isObjectPayload ? payload : {}
  const isValidSuccessEnvelope =
    isObjectPayload &&
    payload.success === true &&
    typeof payload.code === 'number' &&
    typeof payload.message === 'string' &&
    'data' in payload &&
    typeof payload.errors === 'object' &&
    payload.errors !== null &&
    !Array.isArray(payload.errors)

  if (!response.ok || !isValidSuccessEnvelope) {
    const code = envelope.code ?? (response.ok ? 'INVALID_CONTRACT' : status)
    const isAuthError = checkIsAuthError(status, code)
    const defaultMessage = response.ok
      ? 'Response does not match the expected API JSON contract.'
      : `HTTP ${status}: ${response.statusText || 'Request failed.'}`
    const apiError = new ApiError({
      status,
      code,
      message: typeof envelope.message === 'string' && envelope.message ? envelope.message : defaultMessage,
      errors:
        typeof envelope.errors === 'object' && envelope.errors !== null && !Array.isArray(envelope.errors)
          ? envelope.errors
          : {},
      data: 'data' in envelope ? envelope.data : null,
      isNetworkError: false,
      isAuthError,
    })

    if (isAuthError && !skipUnauthorizedHandler && unauthorizedHandler) {
      unauthorizedHandler(apiError)
    }
    throw apiError
  }

  return {
    success: true,
    code: payload.code,
    message: payload.message,
    data: payload.data,
    errors: payload.errors,
  }
}

/**
 * Send a GET request.
 *
 * @param {string} path
 * @param {Record<string, any>} [params]
 * @param {Object} [options]
 */
export function get(path, params, options = {}) {
  return request('GET', path, { ...options, params })
}

/**
 * Send a POST request.
 *
 * @param {string} path
 * @param {*} [body]
 * @param {Object} [options]
 */
export function post(path, body, options = {}) {
  return request('POST', path, { ...options, body })
}

/**
 * Send a PUT request.
 *
 * @param {string} path
 * @param {*} [body]
 * @param {Object} [options]
 */
export function put(path, body, options = {}) {
  return request('PUT', path, { ...options, body })
}

/**
 * Send a DELETE request.
 * By default, a plain object passed as `paramsOrBody` is serialized as query parameters
 * (matching PHP endpoints like `DELETE /app/controller/announcement.php?id=1`).
 * Pass `FormData` or `{ body: ... }` in `options` if a request body is required.
 *
 * @param {string} path
 * @param {Record<string, any>|FormData} [paramsOrBody]
 * @param {Object} [options]
 */
export function del(path, paramsOrBody, options = {}) {
  if (paramsOrBody instanceof FormData || options.body !== undefined) {
    return request('DELETE', path, {
      ...options,
      body: options.body ?? paramsOrBody,
    })
  }

  return request('DELETE', path, {
    ...options,
    params: options.params ?? paramsOrBody,
  })
}

const api = {
  request,
  get,
  post,
  put,
  delete: del,
  ApiError,
  setUnauthorizedHandler,
  getApiBaseUrl,
}

export default api
