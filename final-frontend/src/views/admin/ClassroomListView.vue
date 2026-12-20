<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api, { ApiError } from '../../services/api'
import AppIcon from '@/components/AppIcon.vue'

const STATUS_OPTIONS = [
  { value: 1, label: 'Khả dụng' },
  { value: 0, label: 'Không khả dụng' },
]

const buildings = ref([])
const buildingsWarning = ref('')

const filters = reactive({
  buildingId: '',
  minCapacity: '',
  statuses: [],
  keyword: '',
})

const appliedFilters = reactive({
  building_id: null,
  min_capacity: null,
  statuses: [],
  keyword: '',
})

const classrooms = ref([])
const pagination = reactive({
  page: 1,
  per_page: 10,
  total: 0,
  total_pages: 1,
})

const loading = ref(false)
const deleting = ref(false)
const listError = ref('')
const fieldErrors = reactive({
  min_capacity: '',
})
const feedback = reactive({
  type: '',
  message: '',
})

const deleteTarget = ref(null)

const visiblePages = computed(() => {
  const totalPages = Math.max(1, pagination.total_pages)
  const current = pagination.page
  const start = Math.max(1, current - 2)
  const end = Math.min(totalPages, current + 2)
  const pages = []
  for (let i = start; i <= end; i += 1) {
    pages.push(i)
  }
  return pages
})

function clearFeedback() {
  feedback.type = ''
  feedback.message = ''
}

function validateMinCapacityInput() {
  fieldErrors.min_capacity = ''
  const raw = String(filters.minCapacity ?? '').trim()
  if (raw === '') {
    return null
  }
  if (!/^\d+$/.test(raw) || Number(raw) < 1) {
    fieldErrors.min_capacity = 'Số chỗ tối thiểu phải là số nguyên dương (>= 1).'
    return undefined
  }
  return Number(raw)
}

async function loadBuildings() {
  buildingsWarning.value = ''
  try {
    const res = await api.get('/app/controller/catalog.php', { type: 'buildings' })
    buildings.value = Array.isArray(res.data) ? res.data : []
  } catch (err) {
    buildings.value = []
    if (err instanceof ApiError && err.status === 404) {
      buildingsWarning.value = 'Danh mục giảng đường chưa sẵn sàng, tạm thời hiển thị tùy chọn mặc định.'
    } else if (err instanceof ApiError && !err.isAuthError) {
      buildingsWarning.value = err.message || 'Không thể tải danh sách giảng đường.'
    }
  }
}

async function fetchClassrooms() {
  loading.value = true
  listError.value = ''

  try {
    const params = {
      page: pagination.page,
      per_page: pagination.per_page,
    }
    if (appliedFilters.building_id !== null) {
      params.building_id = appliedFilters.building_id
    }
    if (appliedFilters.min_capacity !== null) {
      params.min_capacity = appliedFilters.min_capacity
    }
    if (appliedFilters.statuses.length > 0) {
      params.statuses = appliedFilters.statuses
    }
    if (appliedFilters.keyword !== '') {
      params.keyword = appliedFilters.keyword
    }

    const res = await api.get('/app/controller/classroom.php', params)
    const data = res.data || {}
    classrooms.value = Array.isArray(data.items) ? data.items : []

    const pageInfo = data.pagination || {}
    pagination.page = Number(pageInfo.page) || pagination.page
    pagination.per_page = Number(pageInfo.per_page) || pagination.per_page
    pagination.total = Number(pageInfo.total) || 0
    pagination.total_pages = Math.max(1, Number(pageInfo.total_pages) || 1)
  } catch (err) {
    classrooms.value = []
    if (err instanceof ApiError) {
      if (err.errors?.min_capacity) {
        fieldErrors.min_capacity = err.errors.min_capacity
      }
      listError.value = err.message || 'Không thể tải danh sách phòng học.'
    } else {
      listError.value = 'Đã xảy ra lỗi khi tải danh sách phòng học.'
    }
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  clearFeedback()
  const parsedCapacity = validateMinCapacityInput()
  if (parsedCapacity === undefined) {
    return
  }

  appliedFilters.building_id = filters.buildingId !== '' ? Number(filters.buildingId) : null
  appliedFilters.min_capacity = parsedCapacity
  appliedFilters.statuses = [...filters.statuses]
  appliedFilters.keyword = String(filters.keyword ?? '').trim()

  pagination.page = 1
  fetchClassrooms()
}

function handleReset() {
  clearFeedback()
  fieldErrors.min_capacity = ''
  filters.buildingId = ''
  filters.minCapacity = ''
  filters.statuses = []
  filters.keyword = ''

  appliedFilters.building_id = null
  appliedFilters.min_capacity = null
  appliedFilters.statuses = []
  appliedFilters.keyword = ''

  pagination.page = 1
  fetchClassrooms()
}

function handlePerPageChange() {
  pagination.page = 1
  fetchClassrooms()
}

function goToPage(targetPage) {
  if (targetPage < 1 || targetPage > pagination.total_pages || targetPage === pagination.page) {
    return
  }
  pagination.page = targetPage
  fetchClassrooms()
}

function openDeleteModal(classroom) {
  clearFeedback()
  deleteTarget.value = classroom
}

function closeDeleteModal() {
  if (!deleting.value) {
    deleteTarget.value = null
  }
}

async function confirmDelete() {
  if (!deleteTarget.value || deleting.value) {
    return
  }

  deleting.value = true
  clearFeedback()
  const target = deleteTarget.value

  try {
    const res = await api.delete('/app/controller/classroom.php', { id: target.id })
    deleteTarget.value = null
    feedback.type = 'success'
    feedback.message = res.message || `Đã xóa phòng học ${target.room_no}.`

    if (classrooms.value.length === 1 && pagination.page > 1) {
      pagination.page -= 1
    }
    await fetchClassrooms()
  } catch (err) {
    deleteTarget.value = null
    feedback.type = 'error'
    if (err instanceof ApiError) {
      feedback.message = err.message || 'Không thể xóa phòng học.'
    } else {
      feedback.message = 'Đã xảy ra lỗi khi xóa phòng học.'
    }
  } finally {
    deleting.value = false
  }
}

function formatRowNumber(index) {
  return (pagination.page - 1) * pagination.per_page + index + 1
}

function statusLabel(flag) {
  return Number(flag) === 1 ? 'Khả dụng' : 'Không khả dụng'
}

function formatDevices(devices) {
  if (!Array.isArray(devices) || devices.length === 0) {
    return '—'
  }
  return devices.map((device) => device.name).join(', ')
}

onMounted(async () => {
  await Promise.all([loadBuildings(), fetchClassrooms()])
})
</script>

<template>
  <section class="classroom-page">
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="classroom" :size="26" /></span>
        <div>
          <h1>Quản lý phòng học</h1>
          <p class="page-subtitle">Tìm kiếm, lọc và quản lý danh sách phòng học trong hệ thống.</p>
        </div>
      </div>
      <RouterLink :to="{ name: 'admin-classrooms-register' }" class="btn btn-primary">
        <AppIcon name="plus" :size="18" />Đăng ký phòng học
      </RouterLink>
    </header>

    <form class="panel" @submit.prevent="handleSearch">
      <div class="form-grid">
        <div class="form-field">
          <label class="form-label" for="building-filter">Giảng đường</label>
          <select id="building-filter" v-model="filters.buildingId" class="form-control">
            <option value="">Tất cả giảng đường</option>
            <option v-for="building in buildings" :key="building.id" :value="String(building.id)">
              {{ building.name }}
            </option>
          </select>
          <p v-if="buildingsWarning" class="field-hint">{{ buildingsWarning }}</p>
        </div>

        <div class="form-field">
          <label class="form-label" for="capacity-filter">Số chỗ tối thiểu</label>
          <input
            id="capacity-filter"
            class="form-control"
            v-model="filters.minCapacity"
            type="number"
            min="1"
            step="1"
            placeholder="Ví dụ: 40"
            @input="fieldErrors.min_capacity = ''"
          />
          <p v-if="fieldErrors.min_capacity" class="field-error">{{ fieldErrors.min_capacity }}</p>
        </div>

        <div class="form-field">
          <label class="form-label" for="keyword-filter">Số phòng / Từ khóa</label>
          <input
            id="keyword-filter"
            class="form-control"
            v-model="filters.keyword"
            type="text"
            maxlength="100"
            placeholder="Nhập số phòng (vd: A101)"
          />
        </div>

        <div class="form-field">
          <span class="form-label">Trạng thái</span>
          <div class="checkbox-group">
            <label v-for="status in STATUS_OPTIONS" :key="status.value" class="checkbox-item">
              <input v-model="filters.statuses" type="checkbox" :value="status.value" />
              <span>{{ status.label }}</span>
            </label>
          </div>
          <p class="field-hint">Bỏ chọn tất cả để hiển thị mọi trạng thái.</p>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary" :disabled="loading">
          <AppIcon name="search" :size="18" />Tìm kiếm
        </button>
        <button type="button" class="btn btn-secondary" :disabled="loading" @click="handleReset">
          Đặt lại
        </button>
      </div>
    </form>

    <div
      v-if="feedback.message"
      class="alert"
      :class="feedback.type === 'success' ? 'alert-success' : 'alert-error'"
      role="status"
    >
      {{ feedback.message }}
    </div>

    <div v-if="listError" class="alert alert-error" role="alert">
      {{ listError }}
    </div>

    <div class="panel">
      <div class="table-toolbar">
        <p>
          Tổng số: <span class="total-pill">{{ pagination.total }}</span> phòng học
        </p>

        <div class="inline-control">
          <label for="per-page-select">Hiển thị</label>
          <select id="per-page-select" v-model.number="pagination.per_page" class="form-control" @change="handlePerPageChange">
            <option :value="10">10 dòng</option>
            <option :value="20">20 dòng</option>
          </select>
        </div>
      </div>

      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>STT</th>
              <th>ID</th>
              <th>Số phòng</th>
              <th>Giảng đường</th>
              <th class="col-number">Số chỗ</th>
              <th>Trạng thái</th>
              <th>Thiết bị</th>
              <th class="col-actions">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="8" class="empty-cell">Đang tải dữ liệu...</td>
            </tr>
            <tr v-else-if="classrooms.length === 0">
              <td colspan="8" class="empty-cell">Không tìm thấy phòng học phù hợp.</td>
            </tr>
            <tr v-for="(room, index) in classrooms" v-else :key="room.id">
              <td>{{ formatRowNumber(index) }}</td>
              <td class="text-muted">#{{ room.id }}</td>
              <td><span class="code-pill">{{ room.room_no }}</span></td>
              <td>{{ room.building_name }}</td>
              <td class="col-number">{{ room.seats }}</td>
              <td>
                <span
                  class="badge"
                  :class="Number(room.available_flag) === 1 ? 'badge-active' : 'badge-inactive'"
                >
                  {{ statusLabel(room.available_flag) }}
                </span>
              </td>
              <td>
                <span :class="{ 'text-muted': !room.devices || room.devices.length === 0 }">
                  {{ formatDevices(room.devices) }}
                </span>
              </td>
              <td class="col-actions">
                <RouterLink
                  :to="{ name: 'admin-classrooms-edit', params: { id: room.id } }"
                  class="btn btn-secondary btn-sm"
                >
                  Sửa
                </RouterLink>
                <button
                  type="button"
                  class="btn btn-danger-soft btn-sm"
                  :disabled="deleting"
                  @click="openDeleteModal(room)"
                >
                  Xóa
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <nav v-if="pagination.total_pages > 1" class="pagination" aria-label="Phân trang phòng học">
        <button
          type="button"
          class="btn btn-secondary btn-sm"
          :disabled="loading || pagination.page <= 1"
          @click="goToPage(pagination.page - 1)"
        >
          Trước
        </button>

        <button
          v-for="pageNum in visiblePages"
          :key="pageNum"
          type="button"
          class="btn btn-sm"
          :class="pageNum === pagination.page ? 'btn-primary' : 'btn-secondary'"
          :disabled="loading"
          @click="goToPage(pageNum)"
        >
          {{ pageNum }}
        </button>

        <button
          type="button"
          class="btn btn-secondary btn-sm"
          :disabled="loading || pagination.page >= pagination.total_pages"
          @click="goToPage(pagination.page + 1)"
        >
          Sau
        </button>
      </nav>
    </div>

    <div v-if="deleteTarget" class="modal-backdrop" role="dialog" aria-modal="true">
      <div class="modal-card">
        <h2>Xác nhận xóa phòng học</h2>
        <p>
          Bạn có chắc chắn muốn xóa phòng học <strong>{{ deleteTarget.room_no }}</strong>
          ({{ deleteTarget.building_name }}) không?
        </p>
        <div class="modal-actions">
          <button type="button" class="btn btn-secondary" :disabled="deleting" @click="closeDeleteModal">
            Hủy
          </button>
          <button type="button" class="btn btn-danger" :disabled="deleting" @click="confirmDelete">
            {{ deleting ? 'Đang xóa...' : 'Xác nhận xóa' }}
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
/* Giao diện chung nằm trong src/assets/main.css (issue #26); ở đây chỉ giữ khoảng cách nút thao tác và hộp thoại xác nhận xóa. */
.col-actions .btn + .btn {
  margin-left: 6px;
}

.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 50;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  background: rgba(17, 24, 39, 0.5);
  backdrop-filter: blur(2px);
}

.modal-card {
  width: 100%;
  max-width: 420px;
  padding: 22px;
  border-top: 4px solid var(--color-danger-strong);
  border-radius: var(--radius-card);
  background: #ffffff;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
}

.modal-card h2 {
  margin: 0 0 10px;
  font-size: 1.15rem;
}

.modal-card p {
  margin: 0 0 18px;
  color: #4b5563;
  line-height: 1.5;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}
</style>
