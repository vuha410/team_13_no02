<script setup>
import { onMounted, ref } from 'vue'
import api, { ApiError, getApiBaseUrl } from '@/services/api'

const loading = ref(false)
const response = ref(null)
const error = ref(null)
const baseUrl = getApiBaseUrl()

async function fetchAnnouncements() {
  loading.value = true
  error.value = null
  response.value = null

  try {
    response.value = await api.get('/app/controller/announcement.php', {
      page: 1,
      per_page: 5,
    })
  } catch (err) {
    if (err instanceof ApiError) {
      error.value = {
        status: err.status,
        code: err.code,
        message: err.message,
        errors: err.errors,
        isNetworkError: err.isNetworkError,
        isAuthError: err.isAuthError,
      }
    } else {
      error.value = { message: err?.message || 'Unknown error' }
    }
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchAnnouncements()
})
</script>

<template>
  <main class="home">
    <h1>Hệ thống Quản lý Giảng đường</h1>
    <p>Frontend Vue 3 đã sẵn sàng.</p>

    <section class="api-check">
      <div class="api-check-header">
        <h2>API Client Verification</h2>
        <button type="button" :disabled="loading" @click="fetchAnnouncements">
          {{ loading ? 'Đang tải...' : 'Kiểm tra lại' }}
        </button>
      </div>
      <p class="api-meta">
        Base URL: <code>{{ baseUrl }}</code> · Endpoint:
        <code>GET /app/controller/announcement.php?page=1&amp;per_page=5</code>
      </p>

      <div v-if="loading" class="status status-loading">Đang kết nối tới backend PHP...</div>

      <div v-else-if="error" class="status status-error">
        <strong>Lỗi kết nối / API ({{ error.code || 'ERROR' }}):</strong>
        <span>{{ error.message }}</span>
        <pre>{{ JSON.stringify(error, null, 2) }}</pre>
      </div>

      <div v-else-if="response" class="status status-ok">
        <strong>Kết nối thành công ({{ response.code }}):</strong>
        <span>{{ response.message }}</span>
        <pre>{{ JSON.stringify(response, null, 2) }}</pre>
      </div>
    </section>
  </main>
</template>

<style scoped>
.home {
  max-width: 720px;
  margin: 4rem auto;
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

.api-check-header button {
  padding: 0.4rem 0.85rem;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #ffffff;
  cursor: pointer;
}

.api-check-header button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.api-meta {
  margin: 0.5rem 0 1rem;
  font-size: 0.875rem;
  color: #475569;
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

.status pre {
  margin: 0.75rem 0 0;
  padding: 0.75rem;
  border-radius: 4px;
  background: rgba(15, 23, 42, 0.06);
  overflow-x: auto;
  font-size: 0.8rem;
}
</style>
