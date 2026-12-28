<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import api, { ApiError, getApiBaseUrl, isAvatarTooLarge } from '@/services/api'
import { updateAccount } from '@/services/auth'
import AppIcon from '@/components/AppIcon.vue'

const endpoint = '/app/controller/profile.php'
const passwordFields = [
  { key: 'current_password', label: 'Mật khẩu hiện tại', autocomplete: 'current-password' },
  { key: 'new_password', label: 'Mật khẩu mới', autocomplete: 'new-password', hint: 'Từ 8 đến 32 ký tự, có cả chữ và số.' },
  { key: 'new_password_confirmation', label: 'Nhập lại mật khẩu mới', autocomplete: 'new-password' },
]

const stage = ref('loading') // loading | error | ready
const saving = ref('') // '' | update | password: one request at a time, because a new password renews the session ID
const profile = reactive({ email: '', name: '', avatar: null })
const name = ref('')
const passwords = reactive({ current_password: '', new_password: '', new_password_confirmation: '' })
const errors = ref({})
const notice = ref(null) // { form, type, text }

const chosenFile = ref(null)
const chosenUrl = ref('')
const fileInputKey = ref(0)
const avatarFailed = ref(false)
const avatarUrl = computed(() => {
  if (chosenUrl.value) return chosenUrl.value
  return profile.avatar && !avatarFailed.value
    ? `${getApiBaseUrl()}/web/avatar/${encodeURIComponent(profile.avatar)}`
    : ''
})

function setFile(file) {
  if (chosenUrl.value) URL.revokeObjectURL(chosenUrl.value)
  chosenFile.value = file
  chosenUrl.value = file ? URL.createObjectURL(file) : ''
  clearError('avatar')
}

function clearFile() {
  setFile(null)
  fileInputKey.value += 1
}

function clearError(field) {
  delete errors.value[field]
  notice.value = null
}

function showProfile(data) {
  Object.assign(profile, data)
  avatarFailed.value = false
  name.value = data.name
  updateAccount(data)
}

const messageOf = (err) =>
  err instanceof ApiError && !err.isNetworkError ? err.message : 'Không kết nối được máy chủ. Vui lòng thử lại.'

async function load() {
  stage.value = 'loading'
  try {
    showProfile((await api.get(endpoint)).data)
    stage.value = 'ready'
  } catch {
    stage.value = 'error'
  }
}

async function send(action, body, onSuccess) {
  if (saving.value) return
  saving.value = action
  errors.value = {}
  notice.value = null
  try {
    const result = await api.post(`${endpoint}?action=${action}`, body)
    onSuccess(result.data)
    notice.value = { form: action, type: 'success', text: result.message }
  } catch (err) {
    if (action === 'update' && isAvatarTooLarge(err, chosenFile.value)) {
      errors.value = { avatar: 'Avatar không vượt quá 2MB.' }
    } else if (err.status === 422 && Object.keys(err.errors).length) {
      errors.value = { ...err.errors }
    } else {
      notice.value = { form: action, type: 'error', text: messageOf(err) }
    }
  } finally {
    saving.value = ''
  }
}

function saveProfile() {
  const data = new FormData()
  data.append('name', name.value)
  if (chosenFile.value) data.append('avatar', chosenFile.value)
  return send('update', data, (saved) => {
    clearFile()
    showProfile(saved)
  })
}

function savePassword() {
  return send('password', { ...passwords }, () => {
    for (const { key } of passwordFields) passwords[key] = ''
  })
}

onMounted(load)
onBeforeUnmount(() => setFile(null))
</script>

<template>
  <section aria-labelledby="profile-title">
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="user" :size="26" /></span>
        <div>
          <h1 id="profile-title">Hồ sơ</h1>
          <p class="page-subtitle">Cập nhật tên hiển thị, avatar và mật khẩu của bạn.</p>
        </div>
      </div>
    </header>

    <p v-if="stage === 'loading'" role="status">Đang tải hồ sơ…</p>
    <div v-else-if="stage === 'error'" class="panel form-panel">
      <p class="alert alert-error" role="alert">Không tải được hồ sơ. Vui lòng thử lại.</p>
      <button type="button" class="btn btn-secondary" @click="load">Tải lại</button>
    </div>

    <template v-else>
      <form
        class="panel form-panel" aria-labelledby="info-title" novalidate
        :aria-busy="saving === 'update'" @submit.prevent="saveProfile"
      >
        <h2 id="info-title" class="panel-title">Thông tin tài khoản</h2>
        <p
          v-if="notice?.form === 'update'" class="alert" :class="`alert-${notice.type}`"
          :role="notice.type === 'error' ? 'alert' : 'status'"
        >{{ notice.text }}</p>
        <div class="form-stack">
          <div class="form-field">
            <span class="form-label">Email</span>
            <span class="email">{{ profile.email }}</span>
          </div>
          <div class="form-field">
            <label class="form-label" for="name">Tên hiển thị</label>
            <input
              id="name" v-model="name" class="form-control" type="text" name="name" autocomplete="name"
              :disabled="Boolean(saving)" :aria-invalid="errors.name ? 'true' : undefined"
              :aria-describedby="errors.name ? 'name-error' : undefined" @input="clearError('name')"
            />
            <span v-if="errors.name" id="name-error" class="field-error" role="alert">{{ errors.name }}</span>
          </div>
          <div class="form-field">
            <label class="form-label" for="avatar">Avatar</label>
            <div class="avatar-row">
              <span class="avatar">
                <img v-if="avatarUrl" :src="avatarUrl" :alt="chosenFile ? 'Avatar mới chọn' : 'Avatar hiện tại'" @error="avatarFailed = true" />
                <svg v-else viewBox="0 0 32 32" role="img" aria-label="Chưa có avatar">
                  <circle cx="16" cy="12" r="6" />
                  <path d="M4 32c0-7 5-12 12-12s12 5 12 12z" />
                </svg>
              </span>
              <template v-if="chosenFile">
                <span class="file-name">{{ chosenFile.name }}</span>
                <button type="button" class="btn btn-secondary btn-sm" :disabled="Boolean(saving)" @click="clearFile">Bỏ chọn</button>
              </template>
            </div>
            <input
              id="avatar" :key="fileInputKey" class="form-control" type="file" name="avatar" accept=".jpg,.jpeg,.png,.gif"
              :disabled="Boolean(saving)" :aria-invalid="errors.avatar ? 'true' : undefined"
              :aria-describedby="errors.avatar ? 'avatar-error avatar-hint' : 'avatar-hint'"
              @change="setFile($event.target.files?.[0] ?? null)"
            />
            <span v-if="errors.avatar" id="avatar-error" class="field-error" role="alert">{{ errors.avatar }}</span>
            <p id="avatar-hint" class="field-hint">jpg, jpeg, png hoặc gif, tối đa 2MB. Không chọn thì giữ ảnh hiện tại.</p>
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" :disabled="Boolean(saving)">
            {{ saving === 'update' ? 'Đang cập nhật…' : 'Cập nhật' }}
          </button>
        </div>
      </form>

      <form
        class="panel form-panel" aria-labelledby="password-title" novalidate
        :aria-busy="saving === 'password'" @submit.prevent="savePassword"
      >
        <h2 id="password-title" class="panel-title">Đổi mật khẩu</h2>
        <p
          v-if="notice?.form === 'password'" class="alert" :class="`alert-${notice.type}`"
          :role="notice.type === 'error' ? 'alert' : 'status'"
        >{{ notice.text }}</p>
        <!-- Lets password managers know which account the new password belongs to. -->
        <input type="text" name="username" autocomplete="username" :value="profile.email" hidden readonly />
        <div class="form-stack">
          <div v-for="field in passwordFields" :key="field.key" class="form-field">
            <label class="form-label" :for="field.key">{{ field.label }}</label>
            <input
              :id="field.key" v-model="passwords[field.key]" class="form-control" type="password" :name="field.key"
              :autocomplete="field.autocomplete" :disabled="Boolean(saving)"
              :aria-invalid="errors[field.key] ? 'true' : undefined"
              :aria-describedby="errors[field.key] ? `${field.key}-error` : field.hint ? `${field.key}-hint` : undefined"
              @input="clearError(field.key)"
            />
            <span v-if="errors[field.key]" :id="`${field.key}-error`" class="field-error" role="alert">{{ errors[field.key] }}</span>
            <p v-if="field.hint" :id="`${field.key}-hint`" class="field-hint">{{ field.hint }}</p>
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary" :disabled="Boolean(saving)">
            {{ saving === 'password' ? 'Đang đổi…' : 'Đổi mật khẩu' }}
          </button>
        </div>
      </form>
    </template>
  </section>
</template>

<style scoped>
.form-panel {
  max-width: 40rem;
}

.email,
.file-name {
  min-width: 0;
  overflow-wrap: anywhere;
}

.avatar-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.avatar {
  flex: none;
  width: 72px;
  height: 72px;
  overflow: hidden;
  border-radius: 50%;
  background: #e5e7eb;
}

.avatar img,
.avatar svg {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
  fill: #9ca3af;
}
</style>
