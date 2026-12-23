<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import { clearSession } from '@/services/auth'

const props = defineProps({ timetableId: String })
const editing = props.timetableId !== undefined
const endpoint = '/app/controller/timetable_registration.php'
const requestOptions = { skipUnauthorizedHandler: true }
const router = useRouter()
const options = ref(null)
const subject = ref(null)
const rooms = ref(null)
const selected = ref(null)
const confirmedRoom = ref(null)
const stage = ref('input')
const loadingOptions = ref(false)
const loadingSubject = ref(false)
const searching = ref(false)
const submitting = ref(false)
const error = ref('')
const fieldErrors = ref({})
const form = reactive({
  subject_id: '', class_name: '', student_count: '', week_day: '',
  start_lesson: '', end_lesson: '', building_id: '',
})
const examTypes = ['Tự luận', 'Trắc nghiệm', 'Vấn đáp', 'Thực hành', 'Đồ án / Bài tập lớn']
const days = [2, 3, 4, 5, 6, 7]
const emptyRooms = 'Không có phòng trống phù hợp. Hãy đổi thứ / tiết, giảm sĩ số hoặc bỏ chọn giảng đường (thiết bị yêu cầu do admin khai báo ở môn học).'
let searchVersion = 0
let subjectVersion = 0

function invalidateRooms() {
  searchVersion += 1
  rooms.value = null
  selected.value = null
  searching.value = false
}

for (const key of Object.keys(form)) {
  watch(() => form[key], () => {
    invalidateRooms()
    delete fieldErrors.value[key]
    if (key === 'start_lesson' && form.end_lesson && form.end_lesson >= form.start_lesson) {
      delete fieldErrors.value.end_lesson
    }
    error.value = ''
  }, { flush: 'sync' })
}

watch(selected, (id) => {
  if (id !== null) delete fieldErrors.value.classroom_id
})

function showError(exception) {
  if (exception.isAuthError) {
    // No16 uses 403 even when the session has expired or the account was locked.
    clearSession()
    router.replace({ name: 'login' })
    return
  }
  fieldErrors.value = { ...fieldErrors.value, ...exception.errors }
  error.value = Object.keys(fieldErrors.value).length ? '' : exception.message
}

async function loadOptions() {
  loadingOptions.value = true
  fieldErrors.value = {}
  error.value = ''
  try {
    const { data } = await api.get(endpoint, undefined, requestOptions)
    if (editing) {
      const { data: timetable } = await api.get(endpoint, {
        action: 'edit', timetable_id: props.timetableId,
      }, requestOptions)
      for (const key of Object.keys(form)) form[key] = timetable[key]
      if (await loadSubject(false)) await search(timetable.classroom_id)
    }
    options.value = data
  } catch (exception) {
    showError(exception)
  } finally {
    loadingOptions.value = false
  }
}

async function loadSubject(resetStudentCount = true) {
  const version = ++subjectVersion
  subject.value = null
  if (resetStudentCount) form.student_count = ''
  loadingSubject.value = Boolean(form.subject_id)
  if (!form.subject_id) return
  try {
    const { data } = await api.get(endpoint, { action: 'subject', id: form.subject_id }, requestOptions)
    if (version === subjectVersion) {
      subject.value = data
      if (resetStudentCount) form.student_count = data.student_count
      return true
    }
  } catch (exception) {
    if (version === subjectVersion) showError(exception)
  } finally {
    if (version === subjectVersion) loadingSubject.value = false
  }
}

onMounted(loadOptions)

async function search(currentRoomId = null) {
  invalidateRooms()
  const version = searchVersion
  searching.value = true
  error.value = ''
  fieldErrors.value = fieldErrors.value.class_name ? { class_name: fieldErrors.value.class_name } : {}
  try {
    const { class_name, ...criteria } = form
    const request = editing
      ? { action: 'edit-rooms', timetable_id: props.timetableId, ...criteria }
      : { action: 'rooms', ...criteria }
    const { data } = await api.get(endpoint, request, requestOptions)
    if (version === searchVersion) {
      rooms.value = data
      if (data.some((room) => room.id === currentRoomId)) selected.value = currentRoomId
    }
  } catch (exception) {
    if (version === searchVersion) showError(exception)
  } finally {
    if (version === searchVersion) searching.value = false
  }
}

async function submit(action) {
  if (submitting.value || searching.value || loadingSubject.value) return
  submitting.value = true
  error.value = ''
  fieldErrors.value = {}
  try {
    const query = new URLSearchParams({ action: editing ? (action === 'confirm' ? 'edit-confirm' : 'update') : action })
    if (editing) query.set('timetable_id', props.timetableId)
    const { data } = await api.post(`${endpoint}?${query}`, { ...form, classroom_id: selected.value }, requestOptions)
    if (action === 'confirm') {
      confirmedRoom.value = data
      stage.value = 'confirm'
    } else {
      stage.value = 'done'
    }
  } catch (exception) {
    if (exception.status === 422) stage.value = 'input'
    if (editing && exception.status === 404) options.value = null
    if (exception.errors?.classroom_id && selected.value !== null) invalidateRooms()
    showError(exception)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section>
    <header class="page-header">
      <h1>Thời khóa biểu &gt; {{ editing ? 'Sửa' : 'Đăng ký' }}</h1>
    </header>

    <ol v-if="options" class="steps" aria-label="Các bước thực hiện">
      <li :class="{ 'is-done': stage !== 'input' }" :aria-current="stage === 'input' ? 'step' : undefined">Nhập thông tin</li>
      <li :class="{ 'is-done': stage === 'done' }" :aria-current="stage === 'confirm' ? 'step' : undefined">Xác nhận thông tin</li>
      <li :aria-current="stage === 'done' ? 'step' : undefined">Hoàn tất</li>
    </ol>
    <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>
    <p v-if="loadingOptions" role="status">Đang tải danh mục…</p>
    <button v-else-if="!options" type="button" @click="loadOptions">Tải lại danh mục</button>

    <form class="panel form-panel" v-else-if="stage === 'input'" novalidate @submit.prevent="submit('confirm')">
      <h2>Nhập thông tin</h2>
      <fieldset class="form-stack" :disabled="submitting">
        <div class="form-field">
          <label class="form-label" for="subject">Môn học</label>
          <select id="subject" class="form-control" v-model="form.subject_id" @change="loadSubject()" :aria-invalid="Boolean(fieldErrors.subject_id)">
            <option value="">Chọn môn học</option>
            <option v-for="item in options.subjects" :key="item.id" :value="item.id">{{ item.label }}</option>
          </select>
          <p v-if="fieldErrors.subject_id" class="field-error" role="alert">{{ fieldErrors.subject_id }}</p>
          <p v-if="loadingSubject" role="status">Đang tải thông tin môn học…</p>
          <button v-else-if="form.subject_id && !subject" type="button" @click="loadSubject(form.student_count === '')">Tải lại môn học</button>
          <p v-if="subject">
            Số sinh viên: {{ subject.student_count }} · Hình thức thi: {{ examTypes[subject.exam_type - 1] }}
            · Kỳ / Năm học: {{ subject.semester_name }} / {{ subject.school_year_name }}
            · Số lớp đã xếp: {{ subject.class_count }}
          </p>
        </div>

        <div class="form-field">
          <label class="form-label" for="class-name">Tên lớp môn học</label>
          <input id="class-name" class="form-control" v-model="form.class_name" :aria-invalid="Boolean(fieldErrors.class_name)">
          <p v-if="fieldErrors.class_name" class="field-error" role="alert">{{ fieldErrors.class_name }}</p>
        </div>
        <div class="form-field">
          <label class="form-label" for="student-count">Sĩ số</label>
          <input id="student-count" class="form-control" v-model="form.student_count" :aria-invalid="Boolean(fieldErrors.student_count)" type="number" min="1" max="500">
          <p v-if="fieldErrors.student_count" class="field-error" role="alert">{{ fieldErrors.student_count }}</p>
        </div>
        <div class="form-field">
          <label class="form-label" for="week-day">Thứ</label>
          <select id="week-day" class="form-control" v-model="form.week_day" :aria-invalid="Boolean(fieldErrors.week_day)">
            <option value="">Chọn thứ</option>
            <option v-for="day in days" :key="day" :value="day">Thứ {{ day }}</option>
          </select>
          <p v-if="fieldErrors.week_day" class="field-error" role="alert">{{ fieldErrors.week_day }}</p>
        </div>
        <div class="form-field">
          <label class="form-label" for="start-lesson">Tiết bắt đầu</label>
          <select id="start-lesson" class="form-control" v-model="form.start_lesson" :aria-invalid="Boolean(fieldErrors.start_lesson)">
            <option value="">Chọn tiết bắt đầu</option>
            <option v-for="period in 10" :key="period" :value="period">{{ period }}</option>
          </select>
          <p v-if="fieldErrors.start_lesson" class="field-error" role="alert">{{ fieldErrors.start_lesson }}</p>
        </div>
        <div class="form-field">
          <label class="form-label" for="end-lesson">Tiết kết thúc</label>
          <select id="end-lesson" class="form-control" v-model="form.end_lesson" :aria-invalid="Boolean(fieldErrors.end_lesson)">
            <option value="">Chọn tiết kết thúc</option>
            <option v-for="period in 10" :key="period" :value="period">{{ period }}</option>
          </select>
          <p v-if="fieldErrors.end_lesson" class="field-error" role="alert">{{ fieldErrors.end_lesson }}</p>
        </div>
        <div class="form-field">
          <label class="form-label" for="building">Giảng đường (tùy chọn)</label>
          <select id="building" class="form-control" v-model="form.building_id" :aria-invalid="Boolean(fieldErrors.building_id)">
            <option value="">Tất cả giảng đường</option>
            <option v-for="building in options.buildings" :key="building.id" :value="building.id">{{ building.name }}</option>
          </select>
          <p v-if="fieldErrors.building_id" class="field-error" role="alert">{{ fieldErrors.building_id }}</p>
        </div>

        <fieldset>
          <legend>Thiết bị yêu cầu</legend>
          <div class="checkbox-group">
            <label class="checkbox-item" v-for="device in options.devices" :key="device.code">
              <input type="checkbox" disabled :checked="subject?.device_codes.includes(device.code)">
              {{ device.name }}
            </label>
          </div>
        </fieldset>

        <button class="btn btn-secondary" type="button" :disabled="searching || loadingSubject" @click="search()">Tìm phòng phù hợp</button>
        <p v-if="searching" role="status">Đang tìm phòng…</p>
        <p v-if="rooms && !rooms.length">{{ emptyRooms }}</p>
        <div v-if="rooms?.length" class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Chọn</th><th>Phòng</th><th>Giảng đường</th><th>Số chỗ</th>
                <th>Chỗ trống</th><th>Thiết bị</th><th>Mức phù hợp</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="room in rooms" :key="room.id">
                <td>
                  <input v-model="selected" type="radio" name="room" :value="room.id" :aria-label="`Chọn phòng ${room.room_no}`">
                </td>
                <td>{{ room.room_no }}</td><td>{{ room.building_name }}</td><td>{{ room.seats }}</td>
                <td>{{ room.spare_seats }}</td><td>{{ room.devices.join(', ') }}</td>
                <td>{{ room.spare_seats <= 10 ? 'Vừa khít' : room.spare_seats <= 30 ? 'Dư ít' : 'Dư nhiều' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-if="fieldErrors.classroom_id" class="field-error" role="alert">{{ fieldErrors.classroom_id }}</p>
        <button class="btn btn-primary" type="submit" :disabled="searching || loadingSubject">Xác nhận</button>
      </fieldset>
    </form>

    <section class="panel form-panel" v-else-if="stage === 'confirm'">
      <h2>Xác nhận thông tin</h2>
      <dl class="confirm-list">
        <div><dt>Môn học</dt><dd>{{ subject?.label }}</dd></div>
        <div><dt>Tên lớp môn học</dt><dd>{{ form.class_name.trim() }}</dd></div>
        <div><dt>Sĩ số</dt><dd>{{ form.student_count }}</dd></div>
        <div><dt>Thứ</dt><dd>Thứ {{ form.week_day }}</dd></div>
        <div><dt>Tiết học</dt><dd>{{ form.start_lesson }} – {{ form.end_lesson }}</dd></div>
        <div><dt>Giảng đường đã chọn</dt><dd>{{ options.buildings.find((item) => item.id === form.building_id)?.name ?? 'Tất cả' }}</dd></div>
        <div><dt>Thiết bị yêu cầu</dt><dd>{{ options.devices.filter((device) => subject?.device_codes.includes(device.code)).map((device) => device.name).join(', ') || 'Không có' }}</dd></div>
        <div><dt>Phòng đã chọn</dt><dd>{{ confirmedRoom.room_no }} · {{ confirmedRoom.building_name }} · {{ confirmedRoom.seats }} chỗ</dd></div>
      </dl>
      <div class="form-actions">
        <button class="btn btn-secondary" type="button" :disabled="submitting" @click="stage = 'input'">Sửa lại</button>
        <button class="btn btn-primary" type="button" :disabled="submitting" @click="submit('register')">
          {{ editing ? (submitting ? 'Đang cập nhật…' : 'Cập nhật') : (submitting ? 'Đang đăng ký…' : 'Đăng ký') }}
        </button>
      </div>
    </section>

    <section class="panel form-panel" v-else>
      <h2>Hoàn tất</h2>
      <p class="alert alert-success">
        {{ editing ? 'Bạn đã cập nhật thành công lớp học vào thời khóa biểu.' : 'Bạn đã đăng ký thành công lớp học vào thời khóa biểu.' }}
      </p>
      <RouterLink class="btn btn-primary" :to="{ name: 'user-timetable' }">Xem thời khóa biểu</RouterLink>
    </section>
  </section>
</template>

<style scoped>
fieldset {
  min-width: 0;
  margin: 0;
  padding: 0;
  border: 0;
}
.form-field, .form-panel, .table-wrapper { min-width: 0; }
.table-wrapper { max-width: 100%; overflow-x: auto; }
.form-panel { overflow-wrap: anywhere; }
</style>
