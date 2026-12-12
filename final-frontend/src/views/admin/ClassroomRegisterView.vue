<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api, { ApiError } from '@/services/api'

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

async function submit() {
  if (pending.value) return

  const action = step.value === 'input' ? 'confirm' : 'register'
  pending.value = true
  errors.value = {}
  message.value = ''

  try {
    const result = await api.post('/app/controller/classroom.php', buildPayload(), {
      params: { action },
    })
    if (action === 'confirm') {
      form.room_no = String(form.room_no ?? '').trim()
      step.value = 'confirm'
    } else {
      message.value = result.message || 'Bạn đã đăng ký thành công phòng học.'
      step.value = 'done'
    }
  } catch (err) {
    if (err instanceof ApiError && err.status === 422) {
      errors.value = err.errors || {}
      step.value = 'input'
    } else {
      message.value = err.message || 'Đã xảy ra lỗi khi đăng ký phòng học.'
    }
  } finally {
    pending.value = false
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

onMounted(() => {
  loadCatalogs()
})
</script>

<template>
  <section aria-labelledby="classroom-registration-title">
    <h1 id="classroom-registration-title">Đăng ký phòng học</h1>

    <p v-if="catalogError" role="alert">{{ catalogError }}</p>

    <template v-if="step === 'done'">
      <h2>Hoàn tất</h2>
      <p role="status">{{ message }}</p>
      <div class="done-actions">
        <RouterLink :to="{ name: 'admin-classrooms' }">Danh sách phòng học</RouterLink>
        <button type="button" @click="resetForm">Đăng ký phòng học khác</button>
        <RouterLink :to="{ name: 'admin-home' }">Trở về trang chủ</RouterLink>
      </div>
    </template>

    <form v-else novalidate :aria-busy="pending || catalogLoading" @submit.prevent="submit">
      <p v-if="message" role="alert">{{ message }}</p>

      <template v-if="step === 'input'">
        <h2>Nhập thông tin</h2>

        <div class="field">
          <label for="room_no">Số phòng</label>
          <input
            id="room_no"
            v-model="form.room_no"
            type="text"
            maxlength="20"
            placeholder="Ví dụ: A101"
            :disabled="pending"
            :aria-describedby="errors.room_no ? 'room_no-error' : undefined"
          />
          <span v-if="errors.room_no" id="room_no-error" role="alert">{{ errors.room_no }}</span>
        </div>

        <div class="field">
          <label for="building_id">Giảng đường</label>
          <select
            id="building_id"
            v-model="form.building_id"
            :disabled="pending || catalogLoading"
            :aria-describedby="errors.building_id ? 'building_id-error' : undefined"
          >
            <option value="">Chọn giảng đường</option>
            <option v-for="building in buildings" :key="building.id" :value="String(building.id)">
              {{ building.name }}
            </option>
          </select>
          <span v-if="errors.building_id" id="building_id-error" role="alert">{{ errors.building_id }}</span>
        </div>

        <div class="field">
          <label for="seats">Số chỗ ngồi</label>
          <input
            id="seats"
            v-model="form.seats"
            type="number"
            min="1"
            max="500"
            step="1"
            placeholder="1 - 500"
            :disabled="pending"
            :aria-describedby="errors.seats ? 'seats-error' : undefined"
          />
          <span v-if="errors.seats" id="seats-error" role="alert">{{ errors.seats }}</span>
        </div>

        <div class="field">
          <label class="checkbox-label" for="available_flag">
            <input
              id="available_flag"
              v-model="form.available_flag"
              type="checkbox"
              :disabled="pending"
              :aria-describedby="errors.available_flag ? 'available_flag-error' : undefined"
            />
            <span>Khả dụng</span>
          </label>
          <span v-if="errors.available_flag" id="available_flag-error" role="alert">{{ errors.available_flag }}</span>
        </div>

        <div class="field">
          <span class="field-title">Thiết bị</span>
          <div class="checkbox-group" :aria-describedby="errors.device_codes ? 'device_codes-error' : undefined">
            <label v-for="device in devices" :key="device.code" class="checkbox-label">
              <input
                v-model="form.device_codes"
                type="checkbox"
                :value="device.code"
                :disabled="pending || catalogLoading"
              />
              <span>{{ device.name }}</span>
            </label>
          </div>
          <span v-if="errors.device_codes" id="device_codes-error" role="alert">{{ errors.device_codes }}</span>
        </div>

        <div class="actions">
          <button :disabled="pending || catalogLoading">Xác nhận</button>
          <RouterLink :to="{ name: 'admin-classrooms' }">Hủy</RouterLink>
        </div>
      </template>

      <template v-else>
        <h2>Xác nhận thông tin</h2>
        <dl>
          <div class="field">
            <dt>Số phòng</dt>
            <dd>{{ form.room_no }}</dd>
          </div>
          <div class="field">
            <dt>Giảng đường</dt>
            <dd>{{ selectedBuildingName }}</dd>
          </div>
          <div class="field">
            <dt>Số chỗ ngồi</dt>
            <dd>{{ form.seats }}</dd>
          </div>
          <div class="field">
            <dt>Trạng thái</dt>
            <dd>{{ form.available_flag ? 'Khả dụng' : 'Không khả dụng' }}</dd>
          </div>
          <div class="field">
            <dt>Thiết bị</dt>
            <dd>{{ selectedDeviceNames }}</dd>
          </div>
        </dl>
        <div class="actions">
          <button type="button" :disabled="pending" @click="step = 'input'; message = ''">Sửa lại</button>
          <button :disabled="pending">Đăng ký</button>
        </div>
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

label,
dt,
.field-title {
  font-weight: 600;
}

.checkbox-label {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 400;
}

.checkbox-group {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem 1.25rem;
}

input[type='text'],
input[type='number'],
select {
  min-width: 0;
  padding: 0.5rem;
  font: inherit;
}

dd {
  margin: 0;
  overflow-wrap: anywhere;
}

[role='alert'] {
  color: #b91c1c;
}

.actions,
.done-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.75rem;
}
</style>
