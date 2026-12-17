<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import { clearSession } from '@/services/auth'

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

watch(form, () => {
  invalidateRooms()
  fieldErrors.value = {}
  error.value = ''
}, { flush: 'sync' })

function showError(exception) {
  if (exception.isAuthError) {
    // No16 uses 403 even when the session has expired or the account was locked.
    clearSession()
    router.replace({ name: 'login' })
    return
  }
  fieldErrors.value = exception.errors ?? {}
  error.value = exception.message
}

async function loadOptions() {
  loadingOptions.value = true
  error.value = ''
  try {
    options.value = (await api.get(endpoint, undefined, requestOptions)).data
  } catch (exception) {
    showError(exception)
  } finally {
    loadingOptions.value = false
  }
}

async function loadSubject() {
  const version = ++subjectVersion
  subject.value = null
  form.student_count = ''
  loadingSubject.value = Boolean(form.subject_id)
  if (!form.subject_id) return
  try {
    const { data } = await api.get(endpoint, { action: 'subject', id: form.subject_id }, requestOptions)
    if (version === subjectVersion) {
      subject.value = data
      form.student_count = data.student_count
    }
  } catch (exception) {
    if (version === subjectVersion) showError(exception)
  } finally {
    if (version === subjectVersion) loadingSubject.value = false
  }
}

watch(() => form.subject_id, loadSubject)
onMounted(loadOptions)

async function search() {
  invalidateRooms()
  const version = searchVersion
  searching.value = true
  error.value = ''
  fieldErrors.value = {}
  try {
    const { class_name, ...criteria } = form
    const { data } = await api.get(endpoint, { action: 'rooms', ...criteria }, requestOptions)
    if (version === searchVersion) rooms.value = data
  } catch (exception) {
    if (version === searchVersion) showError(exception)
  } finally {
    if (version === searchVersion) searching.value = false
  }
}

async function submit(action) {
  if (submitting.value || searching.value || loadingSubject.value) return
  if (action === 'confirm' && selected.value === null) {
    fieldErrors.value = { classroom_id: 'Hãy tìm và chọn phòng học.' }
    return
  }
  submitting.value = true
  error.value = ''
  fieldErrors.value = {}
  try {
    const { data } = await api.post(`${endpoint}?action=${action}`, { ...form, classroom_id: selected.value }, requestOptions)
    if (action === 'confirm') {
      confirmedRoom.value = data
      stage.value = 'confirm'
    } else {
      stage.value = 'done'
    }
  } catch (exception) {
    if (exception.status === 422) stage.value = 'input'
    if (exception.errors?.classroom_id) invalidateRooms()
    showError(exception)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section>
    <header class="page-header">
      <h1>Thời khóa biểu &gt; Đăng ký</h1>
    </header>

    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="loadingOptions" role="status">Đang tải danh mục…</p>
    <button v-else-if="!options" type="button" @click="loadOptions">Tải lại danh mục</button>

    <form v-else-if="stage === 'input'" novalidate @submit.prevent="submit('confirm')">
      <h2>Nhập thông tin</h2>
      <fieldset :disabled="submitting">
        <div>
          <label for="subject">Môn học</label>
          <select id="subject" v-model="form.subject_id">
            <option value="">Chọn môn học</option>
            <option v-for="item in options.subjects" :key="item.id" :value="item.id">{{ item.label }}</option>
          </select>
          <p v-if="fieldErrors.subject_id">{{ fieldErrors.subject_id }}</p>
          <p v-if="loadingSubject" role="status">Đang tải thông tin môn học…</p>
          <button v-else-if="form.subject_id && !subject" type="button" @click="loadSubject">Tải lại môn học</button>
          <p v-if="subject">
            Số sinh viên: {{ subject.student_count }} · Hình thức thi: {{ examTypes[subject.exam_type - 1] }}
            · Kỳ / Năm học: {{ subject.semester_name }} / {{ subject.school_year_name }}
            · Số lớp đã xếp: {{ subject.class_count }}
          </p>
        </div>

        <div>
          <label for="class-name">Tên lớp môn học</label>
          <input id="class-name" v-model="form.class_name">
          <p v-if="fieldErrors.class_name">{{ fieldErrors.class_name }}</p>
        </div>
        <div>
          <label for="student-count">Sĩ số</label>
          <input id="student-count" v-model="form.student_count" type="number" min="1" max="500">
          <p v-if="fieldErrors.student_count">{{ fieldErrors.student_count }}</p>
        </div>
        <div>
          <label for="week-day">Thứ</label>
          <select id="week-day" v-model="form.week_day">
            <option value="">Chọn thứ</option>
            <option v-for="day in days" :key="day" :value="day">Thứ {{ day }}</option>
          </select>
          <p v-if="fieldErrors.week_day">{{ fieldErrors.week_day }}</p>
        </div>
        <div>
          <label for="start-lesson">Tiết bắt đầu</label>
          <select id="start-lesson" v-model="form.start_lesson">
            <option value="">Chọn tiết bắt đầu</option>
            <option v-for="period in 10" :key="period" :value="period">{{ period }}</option>
          </select>
          <p v-if="fieldErrors.start_lesson">{{ fieldErrors.start_lesson }}</p>
        </div>
        <div>
          <label for="end-lesson">Tiết kết thúc</label>
          <select id="end-lesson" v-model="form.end_lesson">
            <option value="">Chọn tiết kết thúc</option>
            <option v-for="period in 10" :key="period" :value="period">{{ period }}</option>
          </select>
          <p v-if="fieldErrors.end_lesson">{{ fieldErrors.end_lesson }}</p>
        </div>
        <div>
          <label for="building">Giảng đường (tùy chọn)</label>
          <select id="building" v-model="form.building_id">
            <option value="">Tất cả giảng đường</option>
            <option v-for="building in options.buildings" :key="building.id" :value="building.id">{{ building.name }}</option>
          </select>
          <p v-if="fieldErrors.building_id">{{ fieldErrors.building_id }}</p>
        </div>

        <fieldset>
          <legend>Thiết bị yêu cầu</legend>
          <label v-for="device in options.devices" :key="device.code">
            <input type="checkbox" disabled :checked="subject?.device_codes.includes(device.code)">
            {{ device.name }}
          </label>
        </fieldset>

        <button type="button" :disabled="searching || loadingSubject" @click="search">Tìm phòng phù hợp</button>
        <p v-if="searching" role="status">Đang tìm phòng…</p>
        <p v-if="rooms && !rooms.length">{{ emptyRooms }}</p>
        <table v-if="rooms?.length">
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
        <p v-if="fieldErrors.classroom_id" role="alert">{{ fieldErrors.classroom_id }}</p>
        <button type="submit" :disabled="searching || loadingSubject">Xác nhận</button>
      </fieldset>
    </form>

    <section v-else-if="stage === 'confirm'">
      <h2>Xác nhận thông tin</h2>
      <dl>
        <dt>Môn học</dt><dd>{{ subject?.label }}</dd>
        <dt>Tên lớp môn học</dt><dd>{{ form.class_name.trim() }}</dd>
        <dt>Sĩ số</dt><dd>{{ form.student_count }}</dd>
        <dt>Thứ</dt><dd>Thứ {{ form.week_day }}</dd>
        <dt>Tiết học</dt><dd>{{ form.start_lesson }} – {{ form.end_lesson }}</dd>
        <dt>Giảng đường đã chọn</dt><dd>{{ options.buildings.find((item) => item.id === form.building_id)?.name ?? 'Tất cả' }}</dd>
        <dt>Thiết bị yêu cầu</dt>
        <dd>{{ options.devices.filter((device) => subject?.device_codes.includes(device.code)).map((device) => device.name).join(', ') || 'Không có' }}</dd>
        <dt>Phòng đã chọn</dt><dd>{{ confirmedRoom.room_no }} · {{ confirmedRoom.building_name }} · {{ confirmedRoom.seats }} chỗ</dd>
      </dl>
      <button type="button" :disabled="submitting" @click="stage = 'input'">Sửa lại</button>
      <button type="button" :disabled="submitting" @click="submit('register')">
        {{ submitting ? 'Đang đăng ký…' : 'Đăng ký' }}
      </button>
    </section>

    <section v-else>
      <h2>Hoàn tất</h2>
      <p>Bạn đã đăng ký thành công lớp học vào thời khóa biểu.</p>
      <RouterLink v-if="router.hasRoute('user-timetable')" :to="{ name: 'user-timetable' }">Xem thời khóa biểu</RouterLink>
      <RouterLink v-else :to="{ name: 'user-home' }">Về trang chủ</RouterLink>
    </section>
  </section>
</template>
