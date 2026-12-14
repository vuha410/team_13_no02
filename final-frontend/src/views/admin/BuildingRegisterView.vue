<script setup>
import { reactive, ref } from 'vue'
import api from '@/services/api'
import AppIcon from '@/components/AppIcon.vue'

const labels = {
  code: 'Mã giảng đường',
  name: 'Tên giảng đường',
  floors: 'Số tầng',
  note: 'Ghi chú',
}
const form = reactive({ code: '', name: '', floors: '', note: '' })
const step = ref('input')
const pending = ref(false)
const errors = ref({})
const message = ref('')

async function submit() {
  if (pending.value) return

  const action = step.value === 'input' ? 'confirm' : 'register'
  pending.value = true
  errors.value = {}
  message.value = ''
  try {
    const result = await api.post('/app/controller/building.php', form, { params: { action } })
    if (action === 'confirm') {
      form.name = form.name.replace(/^\p{White_Space}+|\p{White_Space}+$/gu, '')
      form.note = form.note.replace(/^\p{White_Space}+|\p{White_Space}+$/gu, '')
      step.value = 'confirm'
    } else {
      message.value = result.message
      step.value = 'done'
    }
  } catch (err) {
    if (err.status === 422) {
      errors.value = err.errors
      step.value = 'input'
    } else {
      message.value = err.message
    }
  } finally {
    pending.value = false
  }
}
</script>

<template>
  <section aria-labelledby="registration-title">
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="building" :size="26" /></span>
        <div>
          <h1 id="registration-title">Đăng ký giảng đường</h1>
          <p class="page-subtitle">Nhập thông tin, kiểm tra lại rồi xác nhận đăng ký.</p>
        </div>
      </div>
      <RouterLink :to="{ name: 'admin-buildings' }" class="btn btn-secondary">
        <AppIcon name="list" :size="18" />Danh sách giảng đường
      </RouterLink>
    </header>

    <ol class="steps" aria-label="Các bước đăng ký">
      <li :class="{ 'is-done': step !== 'input' }" :aria-current="step === 'input' ? 'step' : undefined">Nhập thông tin</li>
      <li :class="{ 'is-done': step === 'done' }" :aria-current="step === 'confirm' ? 'step' : undefined">Xác nhận</li>
      <li :aria-current="step === 'done' ? 'step' : undefined">Hoàn tất</li>
    </ol>

    <div v-if="step === 'done'" class="panel form-panel">
      <h2 class="panel-title">Hoàn tất</h2>
      <p class="alert alert-success" role="status">{{ message }}</p>
      <div class="form-actions">
        <RouterLink :to="{ name: 'admin-buildings' }" class="btn btn-primary">Danh sách giảng đường</RouterLink>
        <RouterLink :to="{ name: 'admin-home' }" class="btn btn-secondary">Trở về trang chủ</RouterLink>
      </div>
    </div>
    <form v-else class="panel form-panel" novalidate :aria-busy="pending" @submit.prevent="submit">
      <p v-if="message" class="alert alert-error" role="alert">{{ message }}</p>
      <template v-if="step === 'input'">
        <h2 class="panel-title">Nhập thông tin</h2>
        <div class="form-stack">
          <div v-for="(label, key) in labels" :key="key" class="form-field">
            <label class="form-label" :for="key">{{ label }}</label>
            <textarea v-if="key === 'note'" :id="key" v-model="form.note" class="form-control" rows="4"
              :disabled="pending" :aria-invalid="errors[key] ? 'true' : undefined"
              :aria-describedby="errors[key] ? key + '-error' : undefined"></textarea>
            <input v-else :id="key" v-model="form[key]" class="form-control" :type="key === 'floors' ? 'number' : 'text'"
              :disabled="pending" :aria-invalid="errors[key] ? 'true' : undefined"
              :aria-describedby="errors[key] ? key + '-error' : undefined">
            <span v-if="errors[key]" :id="key + '-error'" class="field-error" role="alert">{{ errors[key] }}</span>
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" :disabled="pending">Xác nhận</button>
          <RouterLink :to="{ name: 'admin-buildings' }" class="btn btn-secondary">Hủy</RouterLink>
        </div>
      </template>
      <template v-else>
        <h2 class="panel-title">Xác nhận thông tin</h2>
        <dl class="confirm-list">
          <div v-for="(label, key) in labels" :key="key">
            <dt>{{ label }}</dt>
            <dd>
              <template v-if="form[key] !== ''">{{ form[key] }}</template>
              <span v-else class="text-muted">—</span>
            </dd>
          </div>
        </dl>
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" :disabled="pending" @click="step = 'input'; message = ''">Sửa lại</button>
          <button class="btn btn-primary" :disabled="pending">Đăng ký</button>
        </div>
      </template>
    </form>
  </section>
</template>

<style scoped>
.form-panel {
  max-width: 40rem;
}
</style>
