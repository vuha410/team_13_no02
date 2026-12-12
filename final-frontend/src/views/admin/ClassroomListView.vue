<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api, { ApiError } from '../../services/api'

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
      <div>
        <h1>Quản lý phòng học</h1>
        <p class="subtitle">Tìm kiếm, lọc và quản lý danh sách phòng học trong hệ thống.</p>
      </div>
      <RouterLink :to="{ name: 'admin-classrooms-register' }" class="btn btn-primary">
        Đăng ký phòng học
      </RouterLink>
    </header>

    <form class="filter-card" @submit.prevent="handleSearch">
      <div class="filter-grid">
        <div class="form-field">
          <label for="building-filter">Giảng đường</label>
          <select id="building-filter" v-model="filters.buildingId">
            <option value="">Tất cả giảng đường</option>
            <option v-for="building in buildings" :key="building.id" :value="String(building.id)">
              {{ building.name }}
            </option>
          </select>
          <p v-if="buildingsWarning" class="field-hint">{{ buildingsWarning }}</p>
        </div>

        <div class="form-field">
          <label for="capacity-filter">Số chỗ tối thiểu</label>
          <input
            id="capacity-filter"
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
          <label for="keyword-filter">Số phòng / Từ khóa</label>
          <input
            id="keyword-filter"
            v-model="filters.keyword"
            type="text"
            maxlength="100"
            placeholder="Nhập số phòng (vd: A101)"
          />
        </div>

        <div class="form-field">
          <span class="field-label">Trạng thái</span>
          <div class="checkbox-group">
            <label v-for="status in STATUS_OPTIONS" :key="status.value" class="checkbox-item">
              <input v-model="filters.statuses" type="checkbox" :value="status.value" />
              <span>{{ status.label }}</span>
            </label>
          </div>
          <p class="field-hint">Bỏ chọn tất cả để hiển thị mọi trạng thái.</p>
        </div>
      </div>

      <div class="filter-actions">
        <button type="submit" class="btn btn-primary" :disabled="loading">
          Tìm kiếm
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

    <div class="table-card">
      <div class="table-toolbar">
        <p class="total-count">
          Tổng số: <strong>{{ pagination.total }}</strong> phòng học
        </p>

        <div class="per-page-control">
          <label for="per-page-select">Hiển thị</label>
          <select id="per-page-select" v-model.number="pagination.per_page" @change="handlePerPageChange">
            <option :value="10">10 dòng</option>
            <option :value="20">20 dòng</option>
          </select>
        </div>
      </div>

      <div class="table-wrapper">
        <table class="classroom-table">
          <thead>
            <tr>
              <th>STT</th>
              <th>ID</th>
              <th>Số phòng</th>
              <th>Giảng đường</th>
              <th>Số chỗ</th>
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
              <td>#{{ room.id }}</td>
              <td class="room-no">{{ room.room_no }}</td>
              <td>{{ room.building_name }}</td>
              <td>{{ room.seats }}</td>
              <td>
                <span
                  class="status-badge"
                  :class="Number(room.available_flag) === 1 ? 'status-active' : 'status-inactive'"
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
                <button
                  type="button"
                  class="btn btn-danger btn-sm"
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
.classroom-page {
  width: 100%;
  color: #1f2937;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 20px;
}

.page-header h1 {
  margin: 0 0 4px;
  font-size: 1.5rem;
  font-weight: 700;
}

.subtitle {
  margin: 0;
  color: #6b7280;
  font-size: 0.95rem;
}

.page-header .btn {
  text-decoration: none;
  display: inline-flex;
  align-items: center;
}

.filter-card,
.table-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  padding: 18px;
  margin-bottom: 18px;
}

.filter-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
}

.form-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.form-field label,
.field-label {
  font-size: 0.875rem;
  font-weight: 600;
  color: #374151;
}

.form-field input[type='text'],
.form-field input[type='number'],
.form-field select,
.per-page-control select {
  padding: 8px 10px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 0.925rem;
  background: #fff;
}

.checkbox-group {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  padding-top: 4px;
}

.checkbox-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-weight: 400;
  cursor: pointer;
}

.field-hint {
  margin: 0;
  font-size: 0.8rem;
  color: #6b7280;
}

.field-error {
  margin: 0;
  font-size: 0.82rem;
  color: #dc2626;
}

.filter-actions {
  display: flex;
  gap: 10px;
  margin-top: 16px;
}

.btn {
  border: 1px solid transparent;
  border-radius: 6px;
  padding: 8px 14px;
  font-size: 0.9rem;
  font-weight: 600;
  cursor: pointer;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-sm {
  padding: 5px 10px;
  font-size: 0.85rem;
}

.btn-primary {
  background: #2563eb;
  color: #ffffff;
}

.btn-secondary {
  background: #f3f4f6;
  border-color: #d1d5db;
  color: #374151;
}

.btn-danger {
  background: #dc2626;
  color: #ffffff;
}

.alert {
  padding: 12px 14px;
  border-radius: 8px;
  margin-bottom: 16px;
  font-size: 0.925rem;
}

.alert-success {
  background: #ecfdf5;
  border: 1px solid #a7f3d0;
  color: #065f46;
}

.alert-error {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}

.table-toolbar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.total-count {
  margin: 0;
  font-size: 0.95rem;
}

.per-page-control {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.9rem;
}

.table-wrapper {
  overflow-x: auto;
}

.classroom-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.92rem;
}

.classroom-table th,
.classroom-table td {
  padding: 10px 12px;
  border-bottom: 1px solid #e5e7eb;
  text-align: left;
  vertical-align: middle;
}

.classroom-table th {
  background: #f9fafb;
  font-weight: 600;
  color: #374151;
}

.room-no {
  font-weight: 600;
}

.col-actions {
  text-align: right;
  white-space: nowrap;
}

.empty-cell {
  text-align: center;
  color: #6b7280;
  padding: 24px 12px;
}

.status-badge {
  display: inline-block;
  padding: 3px 10px;
  border-radius: 9999px;
  font-size: 0.8rem;
  font-weight: 600;
}

.status-active {
  background: #dcfce7;
  color: #166534;
}

.status-inactive {
  background: #fee2e2;
  color: #991b1b;
}

.text-muted {
  color: #9ca3af;
}

.pagination {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 6px;
  margin-top: 16px;
}

.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(17, 24, 39, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  z-index: 50;
}

.modal-card {
  width: 100%;
  max-width: 420px;
  background: #ffffff;
  border-radius: 10px;
  padding: 20px;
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
