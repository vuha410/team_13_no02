<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/api'
import AppIcon from '@/components/AppIcon.vue'

const route = useRoute()
// The register screen belongs to No12. Its link appears once that route exists.
const canRegister = useRouter().hasRoute('register')
const status = ref('loading') // loading | success | invalid | expired | failed
const message = ref('')

async function activate() {
  status.value = 'loading'
  try {
    const result = await api.post(
      '/app/controller/activation.php',
      { token: route.query.token },
      { skipUnauthorizedHandler: true },
    )
    status.value = 'success'
    message.value = result.message
  } catch (err) {
    status.value = { 404: 'invalid', 410: 'expired' }[err.status] ?? 'failed'
    message.value = status.value === 'failed'
      ? 'Chưa kích hoạt được tài khoản. Vui lòng thử lại.'
      : err.message
  }
}

activate()
</script>

<template>
  <main class="activate-page">
    <section class="panel activate-card" aria-labelledby="activate-title">
      <span class="page-icon"><AppIcon name="building" :size="26" /></span>
      <h1 id="activate-title">Kích hoạt tài khoản</h1>

      <p v-if="status === 'loading'" role="status">Đang kích hoạt tài khoản…</p>
      <p v-else-if="status === 'success'" class="alert alert-success" role="status">{{ message }}</p>
      <p v-else class="alert alert-error" role="alert">{{ message }}</p>

      <RouterLink v-if="status === 'success'" :to="{ name: 'login' }" class="btn btn-primary">Đăng nhập</RouterLink>
      <RouterLink v-else-if="status === 'expired' && canRegister" :to="{ name: 'register' }" class="btn btn-primary">
        Đăng ký
      </RouterLink>
      <button v-else-if="status === 'failed'" type="button" class="btn btn-primary" @click="activate">Thử lại</button>
    </section>
  </main>
</template>

<style scoped>
.activate-page {
  display: flex;
  min-height: 100vh;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  background: var(--gradient-brand);
}

.activate-card {
  width: 100%;
  max-width: 420px;
  padding: 2rem;
}

.page-icon {
  background: var(--gradient-brand);
  color: #ffffff;
}

h1 {
  margin: 0.9rem 0 1rem;
  font-size: 1.5rem;
}
</style>
