<script setup>
import { reactive, ref } from 'vue'
import api from '@/services/api'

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
    <h1 id="registration-title">Đăng ký giảng đường</h1>
    <template v-if="step === 'done'">
      <h2>Hoàn tất</h2>
      <p role="status">{{ message }}</p>
      <RouterLink :to="{ name: 'admin-home' }">Trở về trang chủ</RouterLink>
    </template>
    <form v-else novalidate :aria-busy="pending" @submit.prevent="submit">
      <p v-if="message" role="alert">{{ message }}</p>
      <template v-if="step === 'input'">
        <h2>Nhập thông tin</h2>
        <div v-for="(label, key) in labels" :key="key" class="field">
          <label :for="key">{{ label }}</label>
          <textarea v-if="key === 'note'" :id="key" v-model="form.note" rows="4"
            :disabled="pending" :aria-describedby="errors[key] ? key + '-error' : undefined"></textarea>
          <input v-else :id="key" v-model="form[key]" :type="key === 'floors' ? 'number' : 'text'"
            :disabled="pending" :aria-describedby="errors[key] ? key + '-error' : undefined">
          <span v-if="errors[key]" :id="key + '-error'" role="alert">{{ errors[key] }}</span>
        </div>
        <button :disabled="pending">Xác nhận</button>
      </template>
      <template v-else>
        <h2>Xác nhận thông tin</h2>
        <dl>
          <div v-for="(label, key) in labels" :key="key" class="field">
            <dt>{{ label }}</dt>
            <dd>{{ form[key] }}</dd>
          </div>
        </dl>
        <button type="button" :disabled="pending" @click="step = 'input'; message = ''">Sửa lại</button>
        <button :disabled="pending">Đăng ký</button>
      </template>
    </form>
  </section>
</template>

<style scoped>
form {
  max-width: 36rem;
}

.field {
  display: grid;
  gap: 0.375rem;
  margin-bottom: 1rem;
}

label, dt {
  font-weight: 600;
}

input, textarea {
  min-width: 0;
  padding: 0.5rem;
  font: inherit;
}

dd {
  margin: 0;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

[role="alert"] {
  color: #b91c1c;
}

button + button {
  margin-left: 0.75rem;
}
</style>
