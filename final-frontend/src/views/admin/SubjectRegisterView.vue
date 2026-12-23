<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api, { ApiError } from '@/services/api'
import AppIcon from '@/components/AppIcon.vue'
import SubjectFormFields from '@/components/SubjectFormFields.vue'
import {
  buildSubjectPayload,
  createEmptySubjectForm,
  getSubjectExamTypeLabel,
  trimSubjectForm,
} from '@/config/subject'

const props = defineProps({
  id: {
    type: [String, Number],
    default: null,
  },
})

const router = useRouter()
const isEditMode = computed(() => Boolean(props.id))

const schoolYears = ref([])
const semesters = ref([])
const devices = ref([])
const catalogLoading = ref(false)
const catalogError = ref('')

const form = ref(createEmptySubjectForm())
const step = ref('input')
const pending = ref(false)
const errors = ref({})
const message = ref('')

const subjectListRoute = computed(() => {
  return (
    router.getRoutes().find(
      (route) => route.name === 'admin-subjects' || route.path === '/admin/subjects',
    ) ?? null
  )
})

const selectedSchoolYearName = computed(() => {
  const found = schoolYears.value.find((item) => item.code === form.value.school_year_code)
  return found ? found.name : '—'
})

const selectedSemesterName = computed(() => {
  const found = semesters.value.find((item) => item.code === form.value.semester_code)
  return found ? found.name : '—'
})

const selectedExamTypeLabel = computed(() => {
  return getSubjectExamTypeLabel(form.value.exam_type)
})

const selectedDeviceNames = computed(() => {
  const codes = form.value.device_codes
  if (!Array.isArray(codes) || codes.length === 0) {
    return 'Không có'
  }
  const selectedSet = new Set(codes)
  const names = devices.value
    .filter((device) => selectedSet.has(device.code))
    .map((device) => device.name)
  return names.length > 0 ? names.join(', ') : codes.join(', ')
})

async function loadCatalogs() {
  catalogLoading.value = true
  catalogError.value = ''
  try {
    const [yearsRes, semestersRes, devicesRes] = await Promise.all([
      api.get('/app/controller/catalog.php', { type: 'school_years' }),
      api.get('/app/controller/catalog.php', { type: 'semesters' }),
      api.get('/app/controller/catalog.php', { type: 'devices' }),
    ])
    schoolYears.value = Array.isArray(yearsRes.data) ? yearsRes.data : []
    semesters.value = Array.isArray(semestersRes.data) ? semestersRes.data : []
    devices.value = Array.isArray(devicesRes.data) ? devicesRes.data : []
  } catch (err) {
    if (err instanceof ApiError && err.isAuthError) {
      return
    }
    catalogError.value = err.message || 'Không thể tải danh mục năm học, kỳ học và thiết bị.'
  } finally {
    catalogLoading.value = false
  }
}

function resetForm() {
  form.value = createEmptySubjectForm()
  errors.value = {}
  message.value = ''
  pending.value = false
  step.value = 'input'
}

watch(
  () => props.id,
  async (newId, _oldId, onCleanup) => {
    let active = true
    onCleanup(() => {
      active = false
    })

    errors.value = {}
    message.value = ''
    pending.value = false

    if (!newId) {
      resetForm()
      return
    }

    const trimmedId = String(newId).trim()
    if (!/^\d+$/.test(trimmedId) || Number(trimmedId) < 1) {
      router.replace({ name: 'admin-subjects' })
      return
    }

    step.value = 'loading'
    try {
      const res = await api.get('/app/controller/subject.php', { id: trimmedId })
      if (!active) return
      const data = res.data || {}
      form.value = {
        school_year_code: data.school_year_code ?? '',
        semester_code: data.semester_code ?? '',
        name: data.name ?? '',
        teacher_name: data.teacher_name ?? '',
        credits: data.credits != null ? String(data.credits) : '',
        student_count: data.student_count != null ? String(data.student_count) : '',
        exam_type: data.exam_type != null ? String(data.exam_type) : '',
        description: data.description ?? '',
        device_codes: Array.isArray(data.device_codes)
          ? [...data.device_codes]
          : Array.isArray(data.devices)
            ? data.devices.map((device) => device.code)
            : [],
      }
      step.value = 'input'
    } catch (err) {
      if (!active) return
      if (err instanceof ApiError && err.isAuthError) {
        return
      }
      if (err instanceof ApiError && (err.status === 404 || err.status === 422)) {
        router.replace({ name: 'admin-subjects' })
        return
      }
      step.value = 'load-error'
      message.value = err.message || 'Không thể tải thông tin môn học.'
    }
  },
  { immediate: true },
)

async function submit() {
  if (pending.value) return

  const currentId = props.id
  const editing = Boolean(currentId)
  const action = step.value === 'input' ? 'confirm' : editing ? 'update' : 'register'
  pending.value = true
  errors.value = {}
  message.value = ''

  try {
    const payload = buildSubjectPayload(form.value)
    const result = editing
      ? await api.put('/app/controller/subject.php', payload, {
          params: { id: currentId, action },
        })
      : await api.post('/app/controller/subject.php', payload, {
          params: { action },
        })
    if (currentId !== props.id) return

    if (action === 'confirm') {
      form.value = trimSubjectForm(form.value)
      step.value = 'confirm'
    } else {
      message.value =
        result.message ||
        (editing ? 'Bạn đã cập nhật thành công môn học.' : 'Bạn đã đăng ký thành công môn học.')
      step.value = 'done'
    }
  } catch (err) {
    if (currentId !== props.id) return
    if (editing && err instanceof ApiError && err.status === 404) {
      router.replace({ name: 'admin-subjects' })
    } else if (err instanceof ApiError && err.status === 422) {
      errors.value = err.errors || {}
      step.value = 'input'
    } else {
      message.value =
        err.message ||
        (editing ? 'Đã xảy ra lỗi khi cập nhật môn học.' : 'Đã xảy ra lỗi khi đăng ký môn học.')
    }
  } finally {
    if (currentId === props.id) {
      pending.value = false
    }
  }
}

onMounted(() => {
  loadCatalogs()
})
</script>

<template>
  <section aria-labelledby="subject-registration-title">
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="subject" :size="26" /></span>
        <div>
          <h1 id="subject-registration-title">{{ isEditMode ? 'Sửa môn học' : 'Đăng ký môn học' }}</h1>
          <p class="page-subtitle">
            {{
              isEditMode
                ? 'Cập nhật thông tin, kiểm tra lại rồi xác nhận lưu thay đổi.'
                : 'Nhập thông tin, kiểm tra lại rồi xác nhận đăng ký.'
            }}
          </p>
        </div>
      </div>
      <RouterLink v-if="subjectListRoute" :to="{ path: subjectListRoute.path }" class="btn btn-secondary">
        <AppIcon name="list" :size="18" />Danh sách môn học
      </RouterLink>
    </header>

    <ol class="steps" :aria-label="isEditMode ? 'Các bước sửa môn học' : 'Các bước đăng ký'">
      <li
        :class="{ 'is-done': step !== 'input' && step !== 'loading' && step !== 'load-error' }"
        :aria-current="step === 'input' ? 'step' : undefined"
      >
        Nhập thông tin
      </li>
      <li :class="{ 'is-done': step === 'done' }" :aria-current="step === 'confirm' ? 'step' : undefined">Xác nhận</li>
      <li :aria-current="step === 'done' ? 'step' : undefined">Hoàn tất</li>
    </ol>

    <p v-if="catalogError" class="alert alert-error" role="alert">{{ catalogError }}</p>

    <div v-if="step === 'loading'" class="panel form-panel">
      <p role="status">Đang tải thông tin môn học...</p>
    </div>

    <div v-else-if="step === 'load-error'" class="panel form-panel">
      <p class="alert alert-error" role="alert">{{ message }}</p>
    </div>

    <div v-else-if="step === 'done'" class="panel form-panel">
      <h2 class="panel-title">Hoàn tất</h2>
      <p class="alert alert-success" role="status">{{ message }}</p>
      <div class="form-actions">
        <RouterLink v-if="subjectListRoute" :to="{ path: subjectListRoute.path }" class="btn btn-primary">
          Danh sách môn học
        </RouterLink>
        <button v-if="!isEditMode" type="button" class="btn btn-secondary" @click="resetForm">
          Đăng ký môn học khác
        </button>
        <RouterLink :to="{ name: 'admin-home' }" class="btn btn-secondary">Trở về trang chủ</RouterLink>
      </div>
    </div>

    <form v-else class="panel form-panel" novalidate :aria-busy="pending || catalogLoading" @submit.prevent="submit">
      <p v-if="message" class="alert alert-error" role="alert">{{ message }}</p>

      <template v-if="step === 'input'">
        <h2 class="panel-title">Nhập thông tin</h2>

        <SubjectFormFields
          v-model="form"
          :school-years="schoolYears"
          :semesters="semesters"
          :devices="devices"
          :errors="errors"
          :disabled="pending"
          :catalog-loading="catalogLoading"
        />

        <div class="form-actions">
          <button class="btn btn-primary" :disabled="pending || catalogLoading">Xác nhận</button>
          <RouterLink
            :to="subjectListRoute ? { path: subjectListRoute.path } : { name: 'admin-home' }"
            class="btn btn-secondary"
          >
            Hủy
          </RouterLink>
        </div>
      </template>

      <template v-else>
        <h2 class="panel-title">Xác nhận thông tin</h2>
        <dl class="confirm-list">
          <div>
            <dt>Năm học</dt>
            <dd>{{ selectedSchoolYearName }}</dd>
          </div>
          <div>
            <dt>Kỳ học</dt>
            <dd>{{ selectedSemesterName }}</dd>
          </div>
          <div>
            <dt>Tên môn học</dt>
            <dd>{{ form.name }}</dd>
          </div>
          <div>
            <dt>Giáo viên phụ trách</dt>
            <dd>{{ form.teacher_name }}</dd>
          </div>
          <div>
            <dt>Số tín chỉ</dt>
            <dd>{{ form.credits }}</dd>
          </div>
          <div>
            <dt>Số sinh viên</dt>
            <dd>{{ form.student_count }}</dd>
          </div>
          <div>
            <dt>Hình thức thi</dt>
            <dd>{{ selectedExamTypeLabel }}</dd>
          </div>
          <div>
            <dt>Thông tin ngắn gọn</dt>
            <dd>{{ form.description }}</dd>
          </div>
          <div>
            <dt>Thiết bị yêu cầu</dt>
            <dd>{{ selectedDeviceNames }}</dd>
          </div>
        </dl>
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" :disabled="pending" @click="step = 'input'; message = ''">
            Sửa lại
          </button>
          <button class="btn btn-primary" :disabled="pending">{{ isEditMode ? 'Cập nhật' : 'Đăng ký' }}</button>
        </div>
      </template>
    </form>
  </section>
</template>

<style scoped>
.form-panel {
  max-width: 48rem;
}
</style>
