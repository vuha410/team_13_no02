<script setup>
import { nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import api, { getApiBaseUrl } from '@/services/api'
import AppIcon from '@/components/AppIcon.vue'

const endpoint = '/app/controller/user_management.php'
const STATUS = { 0: 'Chưa kích hoạt', 1: 'Hoạt động', 2: 'Bị khóa' }
const STATUS_CLASS = { 0: 'badge-pending', 1: 'badge-active', 2: 'badge-inactive' }

const filters = reactive({ status: '', keyword: '', reset_requested: false })
const applied = ref({ status: '', keyword: '', reset_requested: false })
const perPage = ref(10)
const pagination = ref({ page: 1, per_page: 10, total: 0, total_pages: 1 })
const users = ref([])
const loading = ref(false)
const busy = ref(false)
const error = ref('')
const notice = ref('')
const failedAvatars = ref(new Set())
const preview = ref(null)
const previewClose = ref(null)
let previewOpener = null

// Split after "@" so a narrow column wraps there instead of in the middle of a word.
const emailParts = (address) => {
  const at = address.lastIndexOf('@') + 1
  return [address.slice(0, at), address.slice(at)]
}
const avatarUrl = (file) => `${getApiBaseUrl()}/web/avatar/${encodeURIComponent(file)}`
const hasAvatar = (user) => user.avatar !== '' && !failedAvatars.value.has(user.id)

function avatarFailed(user) {
  failedAvatars.value = new Set(failedAvatars.value).add(user.id)
}

async function load(page = 1) {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get(endpoint, {
      status: applied.value.status,
      keyword: applied.value.keyword,
      reset_requested: applied.value.reset_requested ? 1 : undefined,
      page,
      per_page: perPage.value,
    })
    users.value = data.items
    pagination.value = data.pagination
    failedAvatars.value = new Set()
  } catch (err) {
    error.value = Object.values(err.errors ?? {})[0] || err.message
  } finally {
    loading.value = false
  }
}

function search() {
  notice.value = ''
  applied.value = { ...filters, keyword: filters.keyword.trim() }
  return load()
}

function changePageSize() {
  notice.value = ''
  return load()
}

/** Ask, run one action, then reload the current page so the buttons follow the new state. */
async function act(question, request) {
  if (loading.value || busy.value || !window.confirm(question)) {
    return
  }
  busy.value = true
  error.value = ''
  notice.value = ''
  let message = ''
  let failure = ''
  try {
    message = (await request()).message
  } catch (err) {
    failure = err.message
  } finally {
    busy.value = false
  }
  // Reloading clears the error box, so show the result of the action afterwards.
  await load(pagination.value.page)
  notice.value = message
  error.value = failure || error.value
}

const lock = (user) => act(`Bạn có chắc chắn muốn khóa tài khoản ${user.email}?`,
  () => api.post(endpoint, undefined, { params: { action: 'lock', id: user.id } }))
const unlock = (user) => act(`Mở khóa tài khoản ${user.email}?`,
  () => api.post(endpoint, undefined, { params: { action: 'unlock', id: user.id } }))
const remove = (user) => act(`Bạn có chắc chắn muốn xóa tài khoản ${user.email}?`,
  () => api.delete(endpoint, { id: user.id }))
// Sending mail can take longer than the default 15 s timeout.
const reset = (user) => act(`Cấp lại mật khẩu cho ${user.email}? Mật khẩu mới sẽ được gửi qua email.`,
  () => api.post(endpoint, undefined, { params: { action: 'reset', id: user.id }, timeout: 60000 }))

async function openPreview(user, event) {
  previewOpener = event.currentTarget
  preview.value = user
  await nextTick()
  previewClose.value?.focus()
}

function closePreview() {
  preview.value = null
  previewOpener?.focus()
  previewOpener = null
}

function onKeydown(event) {
  if (event.key === 'Escape' && preview.value) closePreview()
}

onMounted(() => {
  window.addEventListener('keydown', onKeydown)
  load()
})
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <section aria-labelledby="user-list-title" :aria-busy="loading || busy">
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="users" :size="26" /></span>
        <div>
          <h1 id="user-list-title">Quản lý user</h1>
          <p class="page-subtitle">Tìm giáo vụ, khóa / mở khóa, xóa và cấp lại mật khẩu.</p>
        </div>
      </div>
    </header>

    <form class="panel search-form" @submit.prevent="search">
      <div class="form-field">
        <label class="form-label" for="user-status">Trạng thái</label>
        <select id="user-status" v-model="filters.status" class="form-control" :disabled="loading || busy">
          <option value="">Tất cả</option>
          <option v-for="(label, code) in STATUS" :key="code" :value="code">{{ label }}</option>
        </select>
      </div>
      <div class="form-field search-field">
        <label class="form-label" for="user-keyword">Từ khóa</label>
        <input
          id="user-keyword" v-model="filters.keyword" class="form-control" maxlength="100"
          placeholder="Email hoặc tên hiển thị" :disabled="loading || busy"
        >
      </div>
      <label class="checkbox-item reset-filter">
        <input v-model="filters.reset_requested" type="checkbox" :disabled="loading || busy">
        Yêu cầu reset
      </label>
      <button class="btn btn-primary" :disabled="loading || busy"><AppIcon name="search" :size="18" />Tìm kiếm</button>
    </form>

    <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>
    <p v-if="notice" class="alert alert-success" role="status">{{ notice }}</p>

    <div class="panel">
      <div class="table-toolbar">
        <p>Số user tìm thấy: <span class="total-pill">{{ pagination.total }}</span></p>
        <div class="inline-control">
          <label for="user-page-size">Số dòng mỗi trang</label>
          <select
            id="user-page-size" v-model.number="perPage" class="form-control"
            :disabled="loading || busy" @change="changePageSize"
          >
            <option :value="10">10</option>
            <option :value="20">20</option>
          </select>
        </div>
      </div>

      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">STT</th>
              <th scope="col">Avatar</th>
              <th scope="col">Email</th>
              <th scope="col">Tên hiển thị</th>
              <th scope="col">Trạng thái</th>
              <th scope="col">Ngày đăng ký</th>
              <th scope="col" class="col-actions">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="7" class="empty-cell" role="status">Đang tải danh sách…</td>
            </tr>
            <tr v-else-if="!error && users.length === 0">
              <td colspan="7" class="empty-cell">Không tìm thấy user.</td>
            </tr>
            <template v-else>
              <tr v-for="(user, index) in users" :key="user.id">
                <td>{{ (pagination.page - 1) * pagination.per_page + index + 1 }}</td>
                <td>
                  <button
                    v-if="hasAvatar(user)" type="button" class="avatar-button"
                    :aria-label="`Xem ảnh của ${user.email}`" @click="openPreview(user, $event)"
                  >
                    <img :src="avatarUrl(user.avatar)" alt="" @error="avatarFailed(user)">
                  </button>
                  <span v-else class="avatar-placeholder" aria-label="Không có ảnh"><AppIcon name="users" :size="18" /></span>
                </td>
                <td class="text-strong wrap-cell email-cell">{{ emailParts(user.email)[0] }}<wbr>{{ emailParts(user.email)[1] }}</td>
                <td class="wrap-cell name-cell">{{ user.name }}</td>
                <td><span class="badge" :class="STATUS_CLASS[user.status]">{{ STATUS[user.status] }}</span></td>
                <td class="nowrap">{{ user.created }}</td>
                <td class="col-actions">
                  <div class="row-actions">
                  <button
                    v-if="user.reset_requested === 1" type="button" class="btn btn-primary btn-sm"
                    :disabled="loading || busy" @click="reset(user)"
                  >Reset mật khẩu</button>
                  <button
                    v-if="user.status === 1" type="button" class="btn btn-secondary btn-sm"
                    :disabled="loading || busy" @click="lock(user)"
                  >Khóa</button>
                  <button
                    v-else-if="user.status === 2" type="button" class="btn btn-secondary btn-sm"
                    :disabled="loading || busy" @click="unlock(user)"
                  >Mở khóa</button>
                  <button
                    type="button" class="btn btn-danger-soft btn-sm"
                    :disabled="loading || busy" @click="remove(user)"
                  >Xóa</button>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <nav v-if="pagination.total_pages > 1" class="pagination" aria-label="Phân trang user">
        <button
          type="button" class="btn btn-secondary btn-sm"
          :disabled="loading || busy || pagination.page === 1" @click="load(pagination.page - 1)"
        >Trang trước</button>
        <span>Trang {{ pagination.page }} / {{ pagination.total_pages }}</span>
        <button
          type="button" class="btn btn-secondary btn-sm"
          :disabled="loading || busy || pagination.page === pagination.total_pages" @click="load(pagination.page + 1)"
        >Trang sau</button>
      </nav>
    </div>

    <div v-if="preview" class="preview-backdrop" @click.self="closePreview">
      <div class="preview-dialog" role="dialog" aria-modal="true" aria-labelledby="preview-title">
        <header class="preview-header">
          <h2 id="preview-title">Ảnh của {{ preview.email }}</h2>
          <button ref="previewClose" type="button" class="preview-x" aria-label="Đóng" @click="closePreview">×</button>
        </header>
        <img class="preview-image" :src="avatarUrl(preview.avatar)" :alt="`Ảnh của ${preview.email}`">
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" @click="closePreview">Đóng</button>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.search-form {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 12px;
}

.search-field {
  flex: 1 1 240px;
}

.reset-filter {
  min-height: 42px;
}

/* Floor widths keep short emails and names on one line; very long ones still wrap. */
.email-cell {
  min-width: 170px;
}

.name-cell {
  min-width: 100px;
}

.wrap-cell {
  max-width: 260px;
  overflow-wrap: anywhere;
}

.nowrap {
  white-space: nowrap;
}

/* Up to three buttons: let them wrap instead of pushing the table wider than the panel. */
.data-table .col-actions {
  min-width: 150px;
  white-space: normal;
}

.row-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 6px;
}

.badge-pending {
  background: #fef3c7;
  color: #92400e;
}

.avatar-button,
.avatar-placeholder {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  padding: 0;
  overflow: hidden;
  border: 1px solid #e2e8f0;
  border-radius: 50%;
  background: #f1f5f9;
  color: var(--color-muted);
}

.avatar-button {
  cursor: zoom-in;
}

.avatar-button img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.preview-backdrop {
  position: fixed;
  z-index: 50;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  background: rgba(15, 23, 42, 0.6);
}

.preview-dialog {
  max-width: min(92vw, 720px);
  max-height: 92vh;
  padding: 16px 20px 20px;
  overflow: auto;
  border-radius: 14px;
  background: #ffffff;
  box-shadow: 0 30px 60px -24px rgba(15, 23, 42, 0.55);
}

.preview-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
}

.preview-header h2 {
  margin: 0;
  font-size: 1rem;
  overflow-wrap: anywhere;
}

.preview-x {
  flex: none;
  width: 36px;
  height: 36px;
  border: 0;
  border-radius: 8px;
  background: #f1f5f9;
  font-size: 1.4rem;
  line-height: 1;
  cursor: pointer;
}

.preview-image {
  display: block;
  max-width: 100%;
  max-height: 70vh;
  margin: 0 auto;
}
</style>
