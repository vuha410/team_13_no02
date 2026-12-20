<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api, { ApiError } from '@/services/api'
import AppIcon from '@/components/AppIcon.vue'

const props = defineProps({
  id: {
    type: [String, Number],
    default: null,
  },
})

const router = useRouter()
const isEditMode = computed(() => Boolean(props.id))

const buildings = ref([])
const devices = ref([])
const catalogLoading = ref(false)
const catalogError = ref('')

const form = reactive({
  room_no: '',
  building_id: '',
  seats: '',
  available_flag: true,
  device_codes: [],
})

const step = ref('input')
const pending = ref(false)
const errors = ref({})
const message = ref('')

const selectedBuildingName = computed(() => {
  const found = buildings.value.find((b) => String(b.id) === String(form.building_id))
  return found ? found.name : '—'
})

const selectedDeviceNames = computed(() => {
  if (!Array.isArray(form.device_codes) || form.device_codes.length === 0) {
    return 'Không có'
  }
  const selectedSet = new Set(form.device_codes)
  const names = devices.value
    .filter((device) => selectedSet.has(device.code))
    .map((device) => device.name)
  return names.length > 0 ? names.join(', ') : form.device_codes.join(', ')
})

async function loadCatalogs() {
  catalogLoading.value = true
  catalogError.value = ''
  try {
    const [buildingsRes, devicesRes] = await Promise.all([
      api.get('/app/controller/catalog.php', { type: 'buildings' }),
      api.get('/app/controller/catalog.php', { type: 'devices' }),
    ])
    buildings.value = Array.isArray(buildingsRes.data) ? buildingsRes.data : []
    devices.value = Array.isArray(devicesRes.data) ? devicesRes.data : []
  } catch (err) {
    if (err instanceof ApiError && err.isAuthError) {
      return
    }
    catalogError.value = err.message || 'Không thể tải danh mục giảng đường và thiết bị.'
  } finally {
    catalogLoading.value = false
  }
}

function normalizeNumericInput(raw) {
  const trimmed = String(raw ?? '').trim()
  if (trimmed === '') return ''
  return /^\d+$/.test(trimmed) ? Number(trimmed) : trimmed
}

function buildPayload() {
  return {
    room_no: String(form.room_no ?? '').trim(),
    building_id: normalizeNumericInput(form.building_id),
    seats: normalizeNumericInput(form.seats),
    available_flag: form.available_flag ? 1 : 0,
    device_codes: [...form.device_codes],
  }
}

function resetForm() {
  form.room_no = ''
  form.building_id = ''
  form.seats = ''
  form.available_flag = true
  form.device_codes = []
  errors.value = {}
  message.value = ''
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
      router.replace({ name: 'admin-classrooms' })
      return
    }

    step.value = 'loading'
    try {
      const res = await api.get('/app/controller/classroom.php', { id: trimmedId })
      if (!active) return
      const data = res.data || {}
      form.room_no = data.room_no ?? ''
      form.building_id = data.building_id != null ? String(data.building_id) : ''
      form.seats = data.seats != null ? String(data.seats) : ''
      form.available_flag = Number(data.available_flag) === 1
      form.device_codes = Array.isArray(data.device_codes)
        ? [...data.device_codes]
        : Array.isArray(data.devices)
          ? data.devices.map((device) => device.code)
          : []
      step.value = 'input'
    } catch (err) {
      if (!active) return
      if (err instanceof ApiError && err.isAuthError) {
        return
      }
      if (err instanceof ApiError && (err.status === 404 || err.status === 422)) {
        router.replace({ name: 'admin-classrooms' })
        return
      }
      step.value = 'load-error'
      message.value = err.message || 'Không thể tải thông tin phòng học.'
    }
  },
  { immediate: true }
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
    const result = editing
      ? await api.put('/app/controller/classroom.php', buildPayload(), {
          params: { id: currentId, action },
        })
      : await api.post('/app/controller/classroom.php', buildPayload(), {
          params: { action },
        })
    if (currentId !== props.id) return

    if (action === 'confirm') {
      form.room_no = String(form.room_no ?? '').trim()
      step.value = 'confirm'
    } else {
      message.value =
        result.message ||
        (editing ? 'Bạn đã cập nhật thành công phòng học.' : 'Bạn đã đăng ký thành công phòng học.')
      step.value = 'done'
    }
  } catch (err) {
    if (currentId !== props.id) return
    if (editing && err instanceof ApiError && err.status === 404) {
      router.replace({ name: 'admin-classrooms' })
    } else if (err instanceof ApiError && err.status === 422) {
      errors.value = err.errors || {}
      step.value = 'input'
    } else {
      message.value =
        err.message ||
        (editing ? 'Đã xảy ra lỗi khi cập nhật phòng học.' : 'Đã xảy ra lỗi khi đăng ký phòng học.')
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
  <section aria-labelledby="classroom-registration-title">
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="classroom" :size="26" /></span>
        <div>
          <h1 id="classroom-registration-title">{{ isEditMode ? 'Sửa phòng học' : 'Đăng ký phòng học' }}</h1>
          <p class="page-subtitle">
            {{
              isEditMode
                ? 'Cập nhật thông tin, kiểm tra lại rồi xác nhận lưu thay đổi.'
                : 'Nhập thông tin, kiểm tra lại rồi xác nhận đăng ký.'
            }}
          </p>
        </div>
      </div>
      <RouterLink :to="{ name: 'admin-classrooms' }" class="btn btn-secondary">
        <AppIcon name="list" :size="18" />Danh sách phòng học
      </RouterLink>
    </header>

    <ol class="steps" :aria-label="isEditMode ? 'Các bước sửa phòng học' : 'Các bước đăng ký'">
      <li :class="{ 'is-done': step !== 'input' && step !== 'loading' && step !== 'load-error' }" :aria-current="step === 'input' ? 'step' : undefined">Nhập thông tin</li>
      <li :class="{ 'is-done': step === 'done' }" :aria-current="step === 'confirm' ? 'step' : undefined">Xác nhận</li>
      <li :aria-current="step === 'done' ? 'step' : undefined">Hoàn tất</li>
    </ol>

    <p v-if="catalogError" class="alert alert-error" role="alert">{{ catalogError }}</p>

    <div v-if="step === 'loading'" class="panel form-panel">
      <p role="status">Đang tải thông tin phòng học...</p>
    </div>

    <div v-else-if="step === 'load-error'" class="panel form-panel">
      <p class="alert alert-error" role="alert">{{ message }}</p>
    </div>

    <div v-else-if="step === 'done'" class="panel form-panel">
      <h2 class="panel-title">Hoàn tất</h2>
      <p class="alert alert-success" role="status">{{ message }}</p>
      <div class="form-actions">
        <RouterLink :to="{ name: 'admin-classrooms' }" class="btn btn-primary">Danh sách phòng học</RouterLink>
        <button v-if="!isEditMode" type="button" class="btn btn-secondary" @click="resetForm">Đăng ký phòng học khác</button>
        <RouterLink :to="{ name: 'admin-home' }" class="btn btn-secondary">Trở về trang chủ</RouterLink>
      </div>
    </div>

    <form v-else class="panel form-panel" novalidate :aria-busy="pending || catalogLoading" @submit.prevent="submit">
      <p v-if="message" class="alert alert-error" role="alert">{{ message }}</p>

      <template v-if="step === 'input'">
        <h2 class="panel-title">Nhập thông tin</h2>

        <div class="form-stack">
          <div class="form-grid">
            <div class="form-field">
              <label class="form-label" for="room_no">Số phòng</label>
              <input
                id="room_no"
                v-model="form.room_no"
                class="form-control"
                type="text"
                maxlength="20"
                placeholder="Ví dụ: A101"
                :disabled="pending"
                :aria-invalid="errors.room_no ? 'true' : undefined"
                :aria-describedby="errors.room_no ? 'room_no-error' : undefined"
              />
              <span v-if="errors.room_no" id="room_no-error" class="field-error" role="alert">{{ errors.room_no }}</span>
            </div>

            <div class="form-field">
              <label class="form-label" for="building_id">Giảng đường</label>
              <select
                id="building_id"
                v-model="form.building_id"
                class="form-control"
                :disabled="pending || catalogLoading"
                :aria-invalid="errors.building_id ? 'true' : undefined"
                :aria-describedby="errors.building_id ? 'building_id-error' : undefined"
              >
                <option value="">Chọn giảng đường</option>
                <option v-for="building in buildings" :key="building.id" :value="String(building.id)">
                  {{ building.name }}
                </option>
              </select>
              <span v-if="errors.building_id" id="building_id-error" class="field-error" role="alert">{{ errors.building_id }}</span>
            </div>

            <div class="form-field">
              <label class="form-label" for="seats">Số chỗ ngồi</label>
              <input
                id="seats"
                v-model="form.seats"
                class="form-control"
                type="number"
                min="1"
                max="500"
                step="1"
                placeholder="1 - 500"
                :disabled="pending"
                :aria-invalid="errors.seats ? 'true' : undefined"
                :aria-describedby="errors.seats ? 'seats-error' : undefined"
              />
              <span v-if="errors.seats" id="seats-error" class="field-error" role="alert">{{ errors.seats }}</span>
            </div>
          </div>

          <div class="form-field">
            <span class="form-label">Thiết bị</span>
            <div class="checkbox-group device-group" :aria-describedby="errors.device_codes ? 'device_codes-error' : undefined">
              <label v-for="device in devices" :key="device.code" class="checkbox-item device-option">
                <input
                  v-model="form.device_codes"
                  type="checkbox"
                  :value="device.code"
                  :disabled="pending || catalogLoading"
                />
                <span>{{ device.name }}</span>
              </label>
            </div>
            <span v-if="errors.device_codes" id="device_codes-error" class="field-error" role="alert">{{ errors.device_codes }}</span>
          </div>

          <div class="form-field">
            <label class="checkbox-item" for="available_flag">
              <input
                id="available_flag"
                v-model="form.available_flag"
                type="checkbox"
                :disabled="pending"
                :aria-describedby="errors.available_flag ? 'available_flag-error' : 'available_flag-hint'"
              />
              <span class="text-strong">Khả dụng</span>
            </label>
            <p id="available_flag-hint" class="field-hint">
              Bỏ chọn khi phòng đang sửa chữa hoặc ngừng sử dụng: phòng sẽ không được đề xuất khi xếp thời khóa biểu.
            </p>
            <span v-if="errors.available_flag" id="available_flag-error" class="field-error" role="alert">{{ errors.available_flag }}</span>
          </div>
        </div>

        <div class="form-actions">
          <button class="btn btn-primary" :disabled="pending || catalogLoading">Xác nhận</button>
          <RouterLink :to="{ name: 'admin-classrooms' }" class="btn btn-secondary">Hủy</RouterLink>
        </div>
      </template>

      <template v-else>
        <h2 class="panel-title">Xác nhận thông tin</h2>
        <dl class="confirm-list">
          <div>
            <dt>Số phòng</dt>
            <dd><span class="code-pill">{{ form.room_no }}</span></dd>
          </div>
          <div>
            <dt>Giảng đường</dt>
            <dd>{{ selectedBuildingName }}</dd>
          </div>
          <div>
            <dt>Số chỗ ngồi</dt>
            <dd>{{ form.seats }}</dd>
          </div>
          <div>
            <dt>Trạng thái</dt>
            <dd>
              <span class="badge" :class="form.available_flag ? 'badge-active' : 'badge-inactive'">
                {{ form.available_flag ? 'Khả dụng' : 'Không khả dụng' }}
              </span>
            </dd>
          </div>
          <div>
            <dt>Thiết bị</dt>
            <dd>{{ selectedDeviceNames }}</dd>
          </div>
        </dl>
        <div class="form-actions">
          <button type="button" class="btn btn-secondary" :disabled="pending" @click="step = 'input'; message = ''">Sửa lại</button>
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

.device-group {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
}

.device-option {
  padding: 8px 10px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius);
  background: var(--color-surface-muted);
  transition: border-color 0.15s, background-color 0.15s;
}

.device-option:hover {
  border-color: #c7d2fe;
}

.device-option:has(input:checked) {
  border-color: #93c5fd;
  background: var(--color-primary-soft);
}
</style>
