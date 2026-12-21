<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ApiError } from '@/services/api'
import { homePathFor, login } from '@/services/auth'
import AppIcon from '@/components/AppIcon.vue'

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
      <span class="login-logo"><AppIcon name="building" :size="28" /></span>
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
      <p class="auth-link"><RouterLink :to="{ name: 'forgot-password' }">Quên mật khẩu</RouterLink></p>
      <p class="auth-link auth-link-tight">Chưa có tài khoản? <RouterLink :to="{ name: 'register' }">Đăng ký</RouterLink></p>
    </form>
  </main>
</template>

<style scoped src="@/assets/auth.css"></style>
