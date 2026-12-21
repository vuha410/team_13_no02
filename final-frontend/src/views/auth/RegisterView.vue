<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue'
import api, { ApiError } from '@/services/api'
import AppIcon from '@/components/AppIcon.vue'

const endpoint = '/app/controller/register.php'
const form = reactive({ email: '', password: '', password_confirmation: '', name: '' })
const avatar = ref(null)
const avatarUrl = ref('')
const fileInputKey = ref(0)
const stage = ref('input') // input | confirm | done
const fieldErrors = ref({})
const message = ref('')
const doneMessage = ref('')
const submitting = ref(false)
const showPassword = ref(false)

const masked = (value) => '•'.repeat(value.length)
const passwordText = computed(() => (showPassword.value ? form.password : masked(form.password)))
const confirmationText = computed(() => (showPassword.value ? form.password_confirmation : masked(form.password_confirmation)))

function clearError(field) {
  delete fieldErrors.value[field]
  message.value = ''
}

function setAvatar(file) {
  if (avatarUrl.value) URL.revokeObjectURL(avatarUrl.value)
  avatar.value = file
  avatarUrl.value = file ? URL.createObjectURL(file) : ''
  clearError('avatar')
}

function chooseAvatar(event) {
  setAvatar(event.target.files?.[0] ?? null)
}

function removeAvatar() {
  setAvatar(null)
  fileInputKey.value += 1
}

onBeforeUnmount(() => setAvatar(null))

function formData() {
  const data = new FormData()
  for (const [key, value] of Object.entries(form)) data.append(key, value)
  if (avatar.value) data.append('avatar', avatar.value)
  return data
}

async function submit(action) {
  if (submitting.value) return
  submitting.value = true
  fieldErrors.value = {}
  message.value = ''
  try {
    // Registering waits for the SMTP server, which may take longer than the default 15 s.
    const result = await api.post(`${endpoint}?action=${action}`, formData(), {
      skipUnauthorizedHandler: true,
      timeout: action === 'register' ? 60000 : undefined,
    })
    if (action === 'confirm') {
      showPassword.value = false
      stage.value = 'confirm'
    } else {
      doneMessage.value = result.message
      stage.value = 'done'
    }
  } catch (err) {
    if (err instanceof ApiError && err.status === 413) {
      // php -S rejects a body over post_max_size before the API runs; only the avatar can be that large.
      fieldErrors.value = { avatar: 'Avatar không vượt quá 2MB.' }
      stage.value = 'input'
    } else if (err instanceof ApiError && !err.isNetworkError) {
      fieldErrors.value = { ...err.errors }
      if (Object.keys(fieldErrors.value).length) {
        stage.value = 'input'
      } else {
        message.value = err.message
      }
    } else {
      message.value = 'Không kết nối được máy chủ. Vui lòng thử lại.'
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="login-page">
    <section class="login-card register-card" aria-labelledby="register-title">
      <span class="login-logo"><AppIcon name="building" :size="28" /></span>
      <h1 id="register-title">Đăng ký tài khoản</h1>
      <p class="subtitle">Tài khoản giáo vụ, kích hoạt qua email.</p>

      <ol class="steps" aria-label="Các bước đăng ký">
        <li :class="{ 'is-done': stage !== 'input' }" :aria-current="stage === 'input' ? 'step' : undefined">Nhập thông tin</li>
        <li :class="{ 'is-done': stage === 'done' }" :aria-current="stage === 'confirm' ? 'step' : undefined">Xác nhận</li>
        <li :aria-current="stage === 'done' ? 'step' : undefined">Hoàn tất</li>
      </ol>

      <p v-if="message" class="error error-form" role="alert">{{ message }}</p>

      <form v-if="stage === 'input'" novalidate @submit.prevent="submit('confirm')">
        <fieldset :disabled="submitting">
          <div class="field">
            <label for="email">Email</label>
            <p v-if="fieldErrors.email" id="email-error" class="error" role="alert">{{ fieldErrors.email }}</p>
            <input
              id="email" v-model="form.email" type="email" name="email" autocomplete="email"
              :aria-invalid="Boolean(fieldErrors.email)" :aria-describedby="fieldErrors.email ? 'email-error' : undefined"
              @input="clearError('email')"
            />
          </div>
          <div class="field">
            <label for="password">Mật khẩu</label>
            <p v-if="fieldErrors.password" id="password-error" class="error" role="alert">{{ fieldErrors.password }}</p>
            <input
              id="password" v-model="form.password" type="password" name="password" autocomplete="new-password"
              :aria-invalid="Boolean(fieldErrors.password)"
              :aria-describedby="fieldErrors.password ? 'password-error password-hint' : 'password-hint'"
              @input="clearError('password')"
            />
            <p id="password-hint" class="hint">Từ 8 đến 32 ký tự, có cả chữ và số.</p>
          </div>
          <div class="field">
            <label for="password-confirmation">Nhập lại mật khẩu</label>
            <p v-if="fieldErrors.password_confirmation" id="confirmation-error" class="error" role="alert">
              {{ fieldErrors.password_confirmation }}
            </p>
            <input
              id="password-confirmation" v-model="form.password_confirmation" type="password"
              name="password_confirmation" autocomplete="new-password"
              :aria-invalid="Boolean(fieldErrors.password_confirmation)"
              :aria-describedby="fieldErrors.password_confirmation ? 'confirmation-error' : undefined"
              @input="clearError('password_confirmation')"
            />
          </div>
          <div class="field">
            <label for="name">Tên hiển thị</label>
            <p v-if="fieldErrors.name" id="name-error" class="error" role="alert">{{ fieldErrors.name }}</p>
            <input
              id="name" v-model="form.name" type="text" name="name" autocomplete="name"
              :aria-invalid="Boolean(fieldErrors.name)" :aria-describedby="fieldErrors.name ? 'name-error' : undefined"
              @input="clearError('name')"
            />
          </div>
          <div class="field">
            <label for="avatar">Avatar (không bắt buộc)</label>
            <p v-if="fieldErrors.avatar" id="avatar-error" class="error" role="alert">{{ fieldErrors.avatar }}</p>
            <div v-if="avatar" class="avatar-chosen">
              <img :src="avatarUrl" alt="" />
              <span>{{ avatar.name }}</span>
              <button type="button" class="btn btn-secondary btn-sm" @click="removeAvatar">Bỏ ảnh</button>
            </div>
            <input
              id="avatar" :key="fileInputKey" type="file" name="avatar" accept=".jpg,.jpeg,.png,.gif"
              :aria-invalid="Boolean(fieldErrors.avatar)"
              :aria-describedby="fieldErrors.avatar ? 'avatar-error avatar-hint' : 'avatar-hint'"
              @change="chooseAvatar"
            />
            <p id="avatar-hint" class="hint">jpg, jpeg, png hoặc gif, tối đa 2MB.</p>
          </div>

          <button type="submit" class="submit">{{ submitting ? 'Đang kiểm tra...' : 'Xác nhận' }}</button>
        </fieldset>
      </form>

      <section v-else-if="stage === 'confirm'" aria-label="Xác nhận thông tin">
        <dl class="confirm-list">
          <div><dt>Email</dt><dd>{{ form.email.trim() }}</dd></div>
          <div><dt>Mật khẩu</dt><dd class="secret">{{ passwordText }}</dd></div>
          <div><dt>Nhập lại mật khẩu</dt><dd class="secret">{{ confirmationText }}</dd></div>
          <div><dt>Tên hiển thị</dt><dd>{{ form.name.trim() }}</dd></div>
          <div>
            <dt>Avatar</dt>
            <dd>
              <span v-if="avatar" class="avatar-chosen"><img :src="avatarUrl" alt="" /><span>{{ avatar.name }}</span></span>
              <span v-else>Không chọn</span>
            </dd>
          </div>
        </dl>
        <button type="button" class="link-button" :aria-pressed="showPassword" @click="showPassword = !showPassword">
          {{ showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu' }}
        </button>
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" :disabled="submitting" @click="stage = 'input'">Sửa lại</button>
          <button type="button" class="btn btn-primary" :disabled="submitting" @click="submit('register')">
            {{ submitting ? 'Đang đăng ký...' : 'Đăng ký' }}
          </button>
        </div>
      </section>

      <section v-else aria-label="Hoàn tất">
        <p class="alert alert-success" role="status">{{ doneMessage }}</p>
        <RouterLink class="btn btn-primary" :to="{ name: 'login' }">Đến trang đăng nhập</RouterLink>
      </section>

      <p v-if="stage === 'input'" class="auth-link">
        Đã có tài khoản? <RouterLink :to="{ name: 'login' }">Đăng nhập</RouterLink>
      </p>
    </section>
  </main>
</template>

<style scoped src="@/assets/auth.css"></style>
<style scoped>
.register-card {
  max-width: 520px;
  overflow-wrap: anywhere;
}

fieldset {
  min-width: 0;
  margin: 0;
  padding: 0;
  border: 0;
}

.hint {
  margin: 0.3rem 0 0;
  color: var(--color-muted);
  font-size: 0.8rem;
}

.avatar-chosen {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  margin-bottom: 0.5rem;
  min-width: 0;
}

.avatar-chosen img {
  flex: none;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  object-fit: cover;
}

.avatar-chosen span {
  min-width: 0;
}

.secret {
  letter-spacing: 0.08em;
}

.link-button {
  padding: 0;
  border: 0;
  background: none;
  color: var(--color-accent-dark);
  font: inherit;
  font-size: 0.9rem;
  cursor: pointer;
}
</style>
