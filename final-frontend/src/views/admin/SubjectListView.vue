<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import api, { ApiError } from '@/services/api'
import AppIcon from '@/components/AppIcon.vue'

const EXAM_TYPE_LABELS = {
  1: 'Tự luận',
  2: 'Trắc nghiệm',
  3: 'Vấn đáp',
  4: 'Thực hành',
  5: 'Đồ án / Bài tập lớn',
}

const router = useRouter()

const schoolYears = ref([])
const semesters = ref([])
const catalogWarning = ref('')

const filters = reactive({
  schoolYearCode: '',
  semesterCode: '',
  keyword: '',
})

const appliedFilters = reactive({
  school_year_code: '',
  semester_code: '',
  keyword: '',
})

const subjects = ref([])
const pagination = reactive({
  page: 1,
  per_page: 10,
  total: 0,
  total_pages: 1,
})

const loading = ref(false)
const deleting = ref(false)
const listError = ref('')
const feedback = reactive({
  type: '',
  message: '',
})

const deleteTarget = ref(null)

const registerRoute = computed(() => {
  const routes = router.getRoutes()
  return (
    routes.find(
      (route) => route.name === 'admin-subjects-register' || route.path === '/admin/subjects/register',
    ) ?? null
  )
})

const editRouteRecord = computed(() => {
  const routes = router.getRoutes()
  return (
    routes.find(
      (route) =>
        route.name === 'admin-subjects-edit' ||
        route.path === '/admin/subjects/:id/edit' ||
        route.path === '/admin/subjects/edit',
    ) ?? null
  )
})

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

function buildEditLocation(subjectId) {
  const record = editRouteRecord.value
  if (!record) {
    return null
  }
  if (record.path.includes(':id')) {
    return { path: record.path.replace(':id', String(subjectId)) }
  }
  return { path: record.path, query: { id: subjectId } }
}

async function loadCatalogs() {
  catalogWarning.value = ''
  try {
    const [yearsRes, semestersRes] = await Promise.all([
      api.get('/app/controller/catalog.php', { type: 'school_years' }),
      api.get('/app/controller/catalog.php', { type: 'semesters' }),
    ])
    schoolYears.value = Array.isArray(yearsRes.data) ? yearsRes.data : []
    semesters.value = Array.isArray(semestersRes.data) ? semestersRes.data : []
  } catch (err) {
    schoolYears.value = []
    semesters.value = []
    if (err instanceof ApiError && !err.isAuthError) {
      catalogWarning.value = err.message || 'Không thể tải danh mục năm học và kỳ học.'
    }
  }
}

async function fetchSubjects() {
  loading.value = true
  listError.value = ''

  try {
    const params = {
      page: pagination.page,
      per_page: pagination.per_page,
    }
    if (appliedFilters.school_year_code !== '') {
      params.school_year_code = appliedFilters.school_year_code
    }
    if (appliedFilters.semester_code !== '') {
      params.semester_code = appliedFilters.semester_code
    }
    if (appliedFilters.keyword !== '') {
      params.keyword = appliedFilters.keyword
    }

    const res = await api.get('/app/controller/subject.php', params)
    const data = res.data || {}
    subjects.value = Array.isArray(data.items) ? data.items : []

    const pageInfo = data.pagination || {}
    pagination.page = Number(pageInfo.page) || pagination.page
    pagination.per_page = Number(pageInfo.per_page) || pagination.per_page
    pagination.total = Number(pageInfo.total) || 0
    pagination.total_pages = Math.max(1, Number(pageInfo.total_pages) || 1)
  } catch (err) {
    subjects.value = []
    if (err instanceof ApiError) {
      listError.value = err.message || 'Không thể tải danh sách môn học.'
    } else {
      listError.value = 'Đã xảy ra lỗi khi tải danh sách môn học.'
    }
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  clearFeedback()
  appliedFilters.school_year_code = String(filters.schoolYearCode ?? '').trim()
  appliedFilters.semester_code = String(filters.semesterCode ?? '').trim()
  appliedFilters.keyword = String(filters.keyword ?? '').trim()

  pagination.page = 1
  fetchSubjects()
}

function handleReset() {
  clearFeedback()
  filters.schoolYearCode = ''
  filters.semesterCode = ''
  filters.keyword = ''

  appliedFilters.school_year_code = ''
  appliedFilters.semester_code = ''
  appliedFilters.keyword = ''

  pagination.page = 1
  fetchSubjects()
}

function handlePerPageChange() {
  clearFeedback()
  pagination.page = 1
  fetchSubjects()
}

function goToPage(targetPage) {
  if (targetPage < 1 || targetPage > pagination.total_pages || targetPage === pagination.page) {
    return
  }
  pagination.page = targetPage
  fetchSubjects()
}

function openDeleteModal(subject) {
  clearFeedback()
  deleteTarget.value = subject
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
    const res = await api.delete('/app/controller/subject.php', { id: target.id })
    deleteTarget.value = null
    feedback.type = 'success'
    feedback.message = res.message || `Đã xóa môn học ${target.name}.`

    if (subjects.value.length === 1 && pagination.page > 1) {
      pagination.page -= 1
    }
    await fetchSubjects()
  } catch (err) {
    deleteTarget.value = null
    feedback.type = 'error'
    if (err instanceof ApiError) {
      feedback.message = err.message || 'Không thể xóa môn học.'
    } else {
      feedback.message = 'Đã xảy ra lỗi khi xóa môn học.'
    }
  } finally {
    deleting.value = false
  }
}

function formatRowNumber(index) {
  return (pagination.page - 1) * pagination.per_page + index + 1
}

function formatExamType(subject) {
  if (subject.exam_type_label) {
    return subject.exam_type_label
  }
  return EXAM_TYPE_LABELS[Number(subject.exam_type)] || 'Không xác định'
}

function formatDevices(subject) {
  if (Array.isArray(subject.device_names) && subject.device_names.length > 0) {
    return subject.device_names.join(', ')
  }
  if (Array.isArray(subject.devices) && subject.devices.length > 0) {
    return subject.devices.map((device) => device.name).join(', ')
  }
  return '—'
}

onMounted(async () => {
  await Promise.all([loadCatalogs(), fetchSubjects()])
})
</script>

<template>
  <section class="subject-page" aria-labelledby="subject-list-title" :aria-busy="loading || deleting">
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="subject" :size="26" /></span>
        <div>
          <h1 id="subject-list-title">Quản lý môn học</h1>
          <p class="page-subtitle">Tìm kiếm, lọc và quản lý danh sách môn học theo năm học và kỳ học.</p>
        </div>
      </div>

      <RouterLink
        v-if="registerRoute"
        :to="{ path: registerRoute.path }"
        class="btn btn-primary"
      >
        <AppIcon name="plus" :size="18" />Đăng ký môn học
      </RouterLink>
      <button
        v-else
        type="button"
        class="btn btn-primary"
        disabled
        title="Chức năng đăng ký môn học đang được phát triển"
      >
        <AppIcon name="plus" :size="18" />Đăng ký môn học
      </button>
    </header>

    <form class="panel" @submit.prevent="handleSearch">
      <div class="form-grid">
        <div class="form-field">
          <label class="form-label" for="school-year-filter">Năm học</label>
          <select
            id="school-year-filter"
            v-model="filters.schoolYearCode"
            class="form-control"
            :disabled="loading || deleting"
          >
            <option value="">Tất cả năm học</option>
            <option v-for="year in schoolYears" :key="year.code" :value="year.code">
              {{ year.name }}
            </option>
          </select>
        </div>

        <div class="form-field">
          <label class="form-label" for="semester-filter">Kỳ học</label>
          <select
            id="semester-filter"
            v-model="filters.semesterCode"
            class="form-control"
            :disabled="loading || deleting"
          >
            <option value="">Tất cả kỳ học</option>
            <option v-for="semester in semesters" :key="semester.code" :value="semester.code">
              {{ semester.name }}
            </option>
          </select>
        </div>

        <div class="form-field">
          <label class="form-label" for="subject-keyword-filter">Từ khóa</label>
          <input
            id="subject-keyword-filter"
            v-model="filters.keyword"
            class="form-control"
            type="text"
            maxlength="100"
            placeholder="Nhập tên môn, giáo viên hoặc mô tả"
            :disabled="loading || deleting"
          />
        </div>
      </div>

      <p v-if="catalogWarning" class="field-hint catalog-warning">{{ catalogWarning }}</p>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary" :disabled="loading || deleting">
          <AppIcon name="search" :size="18" />Tìm kiếm
        </button>
        <button type="button" class="btn btn-secondary" :disabled="loading || deleting" @click="handleReset">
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
          Số môn học tìm thấy: <span class="total-pill">{{ pagination.total }}</span>
        </p>

        <div class="inline-control">
          <label for="subject-per-page-select">Hiển thị</label>
          <select
            id="subject-per-page-select"
            v-model.number="pagination.per_page"
            class="form-control"
            :disabled="loading || deleting"
            @change="handlePerPageChange"
          >
            <option :value="10">10 dòng</option>
            <option :value="20">20 dòng</option>
          </select>
        </div>
      </div>

      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">STT</th>
              <th scope="col">Năm học</th>
              <th scope="col">Kỳ học</th>
              <th scope="col">Tên môn học</th>
              <th scope="col">Giáo viên phụ trách</th>
              <th scope="col" class="col-number">Số tín chỉ</th>
              <th scope="col" class="col-number">Số SV</th>
              <th scope="col">Hình thức thi</th>
              <th scope="col">Thiết bị yêu cầu</th>
              <th scope="col" class="col-actions">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="10" class="empty-cell" role="status">Đang tải dữ liệu...</td>
            </tr>
            <tr v-else-if="subjects.length === 0">
              <td colspan="10" class="empty-cell">Không tìm thấy môn học phù hợp.</td>
            </tr>
            <tr v-for="(subject, index) in subjects" v-else :key="subject.id">
              <td>{{ formatRowNumber(index) }}</td>
              <td>{{ subject.school_year_name }}</td>
              <td>{{ subject.semester_name }}</td>
              <td class="text-strong">{{ subject.name }}</td>
              <td>{{ subject.teacher_name }}</td>
              <td class="col-number">{{ subject.credits }}</td>
              <td class="col-number">{{ subject.student_count }}</td>
              <td>{{ formatExamType(subject) }}</td>
              <td>
                <span :class="{ 'text-muted': (!subject.devices || subject.devices.length === 0) && (!subject.device_names || subject.device_names.length === 0) }">
                  {{ formatDevices(subject) }}
                </span>
              </td>
              <td class="col-actions">
                <div class="action-group">
                  <RouterLink
                    v-if="editRouteRecord"
                    :to="buildEditLocation(subject.id)"
                    class="btn btn-secondary btn-sm"
                  >
                    Sửa
                  </RouterLink>
                  <button
                    v-else
                    type="button"
                    class="btn btn-secondary btn-sm"
                    disabled
                    title="Chức năng sửa môn học đang được phát triển"
                  >
                    Sửa
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger-soft btn-sm"
                    :disabled="deleting"
                    @click="openDeleteModal(subject)"
                  >
                    Xóa
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <nav v-if="pagination.total_pages > 1" class="pagination" aria-label="Phân trang môn học">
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

    <div v-if="deleteTarget" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="delete-subject-title">
      <div class="modal-card">
        <h2 id="delete-subject-title">Xác nhận xóa môn học</h2>
        <p>
          Bạn có chắc chắn muốn xóa môn học
          <strong>{{ deleteTarget.name }}</strong>
          ({{ deleteTarget.semester_name }}, {{ deleteTarget.school_year_name }})?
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
.catalog-warning {
  margin-top: 10px;
}

.action-group {
  display: inline-flex;
  align-items: center;
  justify-content: flex-end;
  gap: 6px;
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
