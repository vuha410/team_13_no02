<script setup>
import { ref } from 'vue'
import api, { ApiError } from '@/services/api'
import AppIcon from '@/components/AppIcon.vue'

const email = ref('')
const emailError = ref('')
const message = ref('')
const success = ref('')
const submitting = ref(false)

async function submit() {
  if (submitting.value) {
    return
  }
  submitting.value = true
  emailError.value = ''
  message.value = ''
  success.value = ''

  try {
    const result = await api.post(
      '/app/controller/password_reset.php',
      { email: email.value },
      { skipUnauthorizedHandler: true },
    )
    success.value = result.message
  } catch (err) {
    if (err instanceof ApiError && !err.isNetworkError) {
      emailError.value = err.errors.email ?? ''
      message.value = emailError.value ? '' : err.message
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
      <h1>Quên mật khẩu</h1>
      <p class="subtitle">Nhập email để yêu cầu quản trị viên cấp lại mật khẩu.</p>

      <p v-if="message" class="error error-form" role="alert">{{ message }}</p>
      <p v-if="success" class="alert alert-success" role="status">{{ success }}</p>

      <div class="field">
        <label for="email">Email</label>
        <p v-if="emailError" id="email-error" class="error" role="alert">{{ emailError }}</p>
        <input
          id="email"
          v-model="email"
          type="email"
          name="email"
          autocomplete="email"
          :aria-invalid="Boolean(emailError)"
          :aria-describedby="emailError ? 'email-error' : undefined"
        />
      </div>

      <button type="submit" class="submit" :disabled="submitting">
        {{ submitting ? 'Đang gửi...' : 'Gửi yêu cầu' }}
      </button>
      <p class="auth-link"><RouterLink :to="{ name: 'login' }">Đăng nhập</RouterLink></p>
    </form>
  </main>
</template>

<style scoped src="@/assets/auth.css"></style>
