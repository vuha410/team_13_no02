<script setup>
import { onMounted, onUnmounted, ref } from 'vue'
import api, { ApiError, getApiBaseUrl, setUnauthorizedHandler } from '@/services/api'

const loading = ref(false)
const activeCase = ref('success')
const response = ref(null)
const error = ref(null)
const unauthorizedEvents = ref([])
const baseUrl = getApiBaseUrl()
const origin = typeof window !== 'undefined' ? window.location.origin : 'http://localhost:5173'

function formatApiError(err) {
  if (err instanceof ApiError) {
    return {
      status: err.status,
      code: err.code,
      message: err.message,
      errors: err.errors,
      data: err.data,
      isNetworkError: err.isNetworkError,
      isAuthError: err.isAuthError,
    }
  }
  return { message: err?.message || 'Unknown error' }
}

async function runCase(caseName, fn) {
  activeCase.value = caseName
  loading.value = true
  error.value = null
  response.value = null

  try {
    response.value = await fn()
  } catch (err) {
    error.value = formatApiError(err)
  } finally {
    loading.value = false
  }
}

// Case 1: Success (200 OK)
function testSuccess() {
  return runCase('success', () =>
    api.get('/app/controller/announcement.php', { page: 1, per_page: 5 })
  )
}

// Case 2: Validation Error (422)
function testValidationError() {
  return runCase('validation', () =>
    api.post('/app/controller/announcement.php', { title: '', content: '' })
  )
}

// Case 3: Auth Error (401 / 403) + setUnauthorizedHandler
async function testAuthError() {
  const originalFetch = window.fetch
  window.fetch = async () =>
    new Response(
      JSON.stringify({
        success: false,
        code: 401,
        message: 'Unauthorized: authentication required.',
        data: null,
        errors: {},
      }),
      { status: 401, headers: { 'Content-Type': 'application/json' } }
    )

  try {
    await runCase('auth', () => api.get('/app/controller/announcement.php'))
  } finally {
    window.fetch = originalFetch
  }
}

// Case 4: Network Error
function testNetworkError() {
  return runCase('network', () =>
    api.get('http://127.0.0.1:59999/unreachable', undefined, { timeout: 2500 })
  )
}

// Case 5: Session Cookie (credentials: 'include')
function testSessionCookie() {
  return runCase('session', async () => {
    const res = await api.get(
      '/app/controller/announcement.php',
      { page: 1, per_page: 5 },
      { credentials: 'include' }
    )
    return {
      ...res,
      _sessionCheck: {
        origin: window.location.origin,
        credentials: 'include',
        documentCookieVisible: document.cookie || '(empty or HttpOnly PHPSESSID)',
      },
    }
  })
}

onMounted(() => {
  setUnauthorizedHandler((apiError) => {
    unauthorizedEvents.value.unshift({
      timestamp: new Date().toISOString(),
      status: apiError.status,
      code: apiError.code,
      message: apiError.message,
      isAuthError: apiError.isAuthError,
    })
  })
  testSuccess()
})

onUnmounted(() => {
  setUnauthorizedHandler(null)
})
</script>

<template>
  <main class="home">
    <h1>Hệ thống Quản lý Giảng đường</h1>
    <p>Frontend Vue 3 đã sẵn sàng.</p>

    <section class="api-check">
      <div class="api-check-header">
        <h2>API Client Verification</h2>
        <span class="badge">Active: {{ activeCase }}</span>
      </div>
      <p class="api-meta">
        Base URL: <code>{{ baseUrl }}</code> · Origin: <code>{{ origin }}</code>
      </p>

      <div class="actions">
        <button type="button" :disabled="loading" @click="testSuccess">
          1. Success (200)
        </button>
        <button type="button" :disabled="loading" @click="testValidationError">
          2. Validation (422)
        </button>
        <button type="button" :disabled="loading" @click="testAuthError">
          3. Auth Error (401)
        </button>
        <button type="button" :disabled="loading" @click="testNetworkError">
          4. Network Error
        </button>
        <button type="button" :disabled="loading" @click="testSessionCookie">
          5. Session Cookie
        </button>
      </div>

      <div v-if="loading" class="status status-loading">Đang thực thi request...</div>

      <div v-else-if="error" class="status status-error">
        <strong>ApiError ({{ error.code || 'ERROR' }}):</strong>
        <span>{{ error.message }}</span>
        <pre>{{ JSON.stringify(error, null, 2) }}</pre>
      </div>

      <div v-else-if="response" class="status status-ok">
        <strong>Kết nối thành công ({{ response.code }}):</strong>
        <span>{{ response.message }}</span>
        <pre>{{ JSON.stringify(response, null, 2) }}</pre>
      </div>

      <div v-if="unauthorizedEvents.length" class="handler-log">
        <strong>setUnauthorizedHandler log ({{ unauthorizedEvents.length }}):</strong>
        <pre>{{ JSON.stringify(unauthorizedEvents[0], null, 2) }}</pre>
      </div>

      <details class="devtools-note">
        <summary>Hướng dẫn kiểm tra Session Cookie &amp; CORS trong DevTools</summary>
        <ol>
          <li>Mở ứng dụng từ origin <code>http://localhost:5173</code> và bật tab <strong>Network</strong> trong DevTools.</li>
          <li>Nhấn nút <strong>5. Session Cookie</strong> để gửi request với <code>credentials: 'include'</code>.</li>
          <li>Kiểm tra Response Headers có <code>Access-Control-Allow-Credentials: true</code> và <code>Access-Control-Allow-Origin: http://localhost:5173</code>.</li>
          <li>Nếu backend đã khởi tạo session (<code>session_start()</code>), kiểm tra <code>PHPSESSID</code> trong tab <strong>Cookies</strong> hoặc header <code>Cookie</code> ở các request tiếp theo.</li>
        </ol>
      </details>
    </section>
  </main>
</template>

<style scoped>
.home {
  max-width: 780px;
  margin: 3rem auto;
  padding: 0 1rem;
  font-family: system-ui, -apple-system, sans-serif;
  text-align: center;
}

.api-check {
  margin-top: 2rem;
  padding: 1.25rem;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
  text-align: left;
}

.api-check-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.api-check-header h2 {
  margin: 0;
  font-size: 1.1rem;
}

.badge {
  padding: 0.2rem 0.6rem;
  border-radius: 999px;
  background: #e2e8f0;
  color: #334155;
  font-size: 0.75rem;
  font-weight: 600;
}

.api-meta {
  margin: 0.5rem 0 1rem;
  font-size: 0.875rem;
  color: #475569;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 1rem;
}

.actions button {
  padding: 0.45rem 0.85rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #ffffff;
  font-size: 0.85rem;
  cursor: pointer;
}

.actions button:hover:not(:disabled) {
  background: #f1f5f9;
}

.actions button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.status {
  padding: 0.75rem 1rem;
  border-radius: 6px;
  font-size: 0.875rem;
}

.status-loading {
  background: #eff6ff;
  color: #1e40af;
}

.status-ok {
  background: #ecfdf5;
  color: #065f46;
}

.status-error {
  background: #fef2f2;
  color: #991b1b;
}

.status pre,
.handler-log pre {
  margin: 0.75rem 0 0;
  padding: 0.75rem;
  border-radius: 4px;
  background: rgba(15, 23, 42, 0.06);
  overflow-x: auto;
  font-size: 0.8rem;
}

.handler-log {
  margin-top: 0.75rem;
  padding: 0.75rem 1rem;
  border-radius: 6px;
  background: #fffbeb;
  color: #92400e;
  font-size: 0.875rem;
}

.devtools-note {
  margin-top: 1rem;
  font-size: 0.85rem;
  color: #475569;
}

.devtools-note summary {
  cursor: pointer;
  font-weight: 600;
}

.devtools-note ol {
  margin: 0.5rem 0 0;
  padding-left: 1.25rem;
  line-height: 1.5;
}
</style>
