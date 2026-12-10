<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ApiError } from '@/services/api'
import { homePathFor, login } from '@/services/auth'

const router = useRouter()
const form = reactive({ login_id: '', password: '' })
const fieldErrors = ref({})
const message = ref('')
const submitting = ref(false)

async function submit() {
  if (submitting.value) {
    return
  }
  submitting.value = true
  fieldErrors.value = {}
  message.value = ''

  try {
    const account = await login(form.login_id, form.password)
    await router.replace(homePathFor(account.role))
  } catch (err) {
    if (err instanceof ApiError && !err.isNetworkError) {
      fieldErrors.value = err.errors ?? {}
      // Validation errors are shown above their fields; other errors
      // (wrong password, inactive or locked account) go above the form.
      message.value = Object.keys(fieldErrors.value).length > 0 ? '' : err.message
    } else if (err instanceof ApiError) {
      message.value = 'Không kết nối được máy chủ. Vui lòng thử lại.'
    } else {
      message.value = 'Đã xảy ra lỗi. Vui lòng thử lại.'
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="login-page">
    <form class="login-card" novalidate @submit.prevent="submit">
      <h1>Đăng nhập</h1>
      <p class="subtitle">Hệ thống quản lý giảng đường</p>

      <p v-if="message" class="error error-form" role="alert">{{ message }}</p>

      <div class="field">
        <label for="login_id">Người dùng</label>
        <p v-if="fieldErrors.login_id" id="login_id-error" class="error" role="alert">
          {{ fieldErrors.login_id }}
        </p>
        <input
          id="login_id"
          v-model="form.login_id"
          type="text"
          name="login_id"
          autocomplete="username"
          placeholder="Email hoặc login ID"
          :aria-invalid="Boolean(fieldErrors.login_id)"
          :aria-describedby="fieldErrors.login_id ? 'login_id-error' : undefined"
        />
      </div>

      <div class="field">
        <label for="password">Mật khẩu</label>
        <p v-if="fieldErrors.password" id="password-error" class="error" role="alert">
          {{ fieldErrors.password }}
        </p>
        <input
          id="password"
          v-model="form.password"
          type="password"
          name="password"
          autocomplete="current-password"
          :aria-invalid="Boolean(fieldErrors.password)"
          :aria-describedby="fieldErrors.password ? 'password-error' : undefined"
        />
      </div>

      <button type="submit" class="submit" :disabled="submitting">
        {{ submitting ? 'Đang đăng nhập...' : 'Đăng nhập' }}
      </button>
    </form>
  </main>
</template>

<style scoped>
.login-page {
  display: flex;
  min-height: 100vh;
  align-items: center;
  justify-content: center;
  padding: 1rem;
}

.login-card {
  width: 100%;
  max-width: 380px;
  padding: 1.75rem;
  border: 1px solid var(--color-border);
  border-radius: 12px;
  background: #ffffff;
  box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
}

h1 {
  margin: 0;
  font-size: 1.5rem;
}

.subtitle {
  margin: 0.25rem 0 1.25rem;
  color: var(--color-muted);
  font-size: 0.9rem;
}

.field {
  margin-bottom: 1rem;
}

label {
  display: block;
  margin-bottom: 0.3rem;
  font-size: 0.9rem;
  font-weight: 600;
}

input {
  width: 100%;
  padding: 0.55rem 0.7rem;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font: inherit;
}

input:focus {
  outline: 2px solid #bfdbfe;
  border-color: var(--color-primary);
}

input[aria-invalid='true'] {
  border-color: var(--color-danger);
}

.error {
  margin: 0 0 0.35rem;
  color: var(--color-danger);
  font-size: 0.85rem;
}

.error-form {
  padding: 0.6rem 0.75rem;
  border: 1px solid #fecaca;
  border-radius: 6px;
  background: #fef2f2;
}

.submit {
  width: 100%;
  padding: 0.65rem;
  border: 0;
  border-radius: 6px;
  background: var(--color-primary);
  color: #ffffff;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.submit:hover:not(:disabled) {
  background: var(--color-primary-dark);
}

.submit:disabled {
  opacity: 0.7;
  cursor: wait;
}
</style>
