<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import TimetableDetailDialog from './TimetableDetailDialog.vue'
import api from '@/services/api'
import { loadSession } from '@/services/auth'

const route = useRoute()
const router = useRouter()
const endpoint = '/app/controller/timetable.php'
const options = { skipUnauthorizedHandler: true }
// No15, mẫu HTML dòng 275.
const times = ['07:00', '07:50', '08:40', '09:35', '10:25', '13:00', '13:50', '14:40', '15:35', '16:25']
const catalog = ref(null)
const filters = reactive({ school_year_code: '', semester_code: '', building_id: '', classroom_id: '', subject_id: '' })
const rooms = computed(() => (catalog.value?.classrooms ?? []).filter(room =>
  !filters.building_id || room.building_id === filters.building_id))
const subjects = computed(() => (catalog.value?.subjects ?? []).filter(subject =>
  subject.school_year_code === filters.school_year_code && subject.semester_code === filters.semester_code))
watch(rooms, items => {
  if (!items.some(room => room.id === filters.classroom_id)) filters.classroom_id = ''
})
watch(subjects, items => {
  if (!items.some(subject => subject.id === filters.subject_id)) filters.subject_id = ''
})

const view = ref(route.query.view === 'list' ? 'list' : 'grid')
const items = ref([])
const detail = ref(null)
const busy = ref(false)
const error = ref('')
const page = ref(1)
const size = ref(10)
const pages = computed(() => Math.max(1, Math.ceil(items.value.length / size.value)))
const offset = computed(() => (page.value - 1) * size.value)
const visible = computed(() => items.value.slice(offset.value, offset.value + size.value))
let applied

// Each lane holds ten cells. null marks a cell covered by an earlier rowspan.
const days = computed(() => Array.from({ length: 6 }, (_, index) => {
  const day = index + 2
  const lanes = [Array(10).fill(undefined)]
  const classes = items.value.filter(item => item.week_day === day)
    .sort((a, b) => a.start_lesson - b.start_lesson || a.end_lesson - b.end_lesson)
  for (const item of classes) {
    const start = item.start_lesson - 1
    const span = item.end_lesson - start
    const shared = lanes.find(lane => lane[start]?.span === span)
    if (shared) {
      shared[start].classes.push(item)
      continue
    }
    let lane = lanes.find(column => column[start] === undefined)
    if (!lane) {
      lane = Array(10).fill(undefined)
      lanes.push(lane)
    }
    lane[start] = { span, classes: [item] }
    lane.fill(null, start + 1, item.end_lesson)
  }
  return { day, lanes }
}))

async function load(removeId) {
  if (busy.value) return
  busy.value = true
  error.value = ''
  try {
    if (!catalog.value) {
      catalog.value = (await api.get(endpoint, { action: 'catalog' }, options)).data
      Object.assign(filters, catalog.value.current)
    }
    if (removeId) {
      await api.delete(endpoint, { id: removeId }, options)
    } else {
      applied = { ...filters }
      page.value = 1
      if (route.query.view !== view.value) {
        await router.replace({ query: { view: view.value } })
      }
    }
    items.value = (await api.get(endpoint, { ...applied, view: view.value }, options)).data
    page.value = Math.min(page.value, pages.value)
  } catch (err) {
    items.value = []
    if (err.isAuthError) {
      await loadSession(true)
      await router.replace({ name: 'login' })
    } else {
      error.value = err.isNetworkError ? 'Không thể kết nối đến máy chủ.' : err.message
    }
  } finally {
    busy.value = false
  }
}

function remove(item) {
  const question = `Bạn có chắc chắn muốn xóa lớp ${item.class_name} – ${item.label} (Thứ ${item.week_day}, tiết ${item.start_lesson}–${item.end_lesson}, phòng ${item.room_no})?`
  if (window.confirm(question)) load(item.id)
}

onMounted(() => load())
</script>

<template>
  <section>
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="calendar" :size="26" /></span>
        <h1>Thời khóa biểu</h1>
      </div>
      <RouterLink class="btn btn-primary" :to="{ name: 'user-timetable-register' }">Thêm mới</RouterLink>
    </header>
    <form v-if="catalog" class="panel filters" @submit.prevent="load()">
      <label class="form-field">Năm học
        <select v-model="filters.school_year_code" class="form-control" required>
          <option v-for="y in catalog.school_years" :key="y.code" :value="y.code">{{ y.name }}</option>
        </select>
      </label>
      <label class="form-field">Kỳ học
        <select v-model="filters.semester_code" class="form-control" required>
          <option v-for="s in catalog.semesters" :key="s.code" :value="s.code">{{ s.name }}</option>
        </select>
      </label>
      <label class="form-field">Giảng đường
        <select v-model="filters.building_id" class="form-control">
          <option value="">Tất cả</option>
          <option v-for="b in catalog.buildings" :key="b.id" :value="b.id">{{ b.name }}</option>
        </select>
      </label>
      <label class="form-field">Phòng học
        <select v-model="filters.classroom_id" class="form-control">
          <option value="">Tất cả</option>
          <option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.room_no }}</option>
        </select>
      </label>
      <label class="form-field subject">Môn học
        <select v-model="filters.subject_id" class="form-control">
          <option value="">Tất cả</option>
          <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.label }}</option>
        </select>
      </label>
      <button class="btn btn-primary" :disabled="busy">Tìm kiếm</button>
    </form>
    <p v-if="busy" role="status">Đang tải thời khóa biểu…</p>
    <div v-else-if="error" class="alert alert-error" role="alert">
      {{ error }}
      <button class="btn btn-secondary" @click="load()">Tải lại</button>
    </div>
    <div v-else-if="catalog" class="panel">
      <div class="table-toolbar">
        <p>Số lớp tìm thấy: <span class="total-pill">{{ items.length }}</span></p>
        <label class="inline-control">Hiển thị
          <select v-model="view" class="form-control">
            <option value="grid">Thời khóa biểu</option>
            <option value="list">Theo lớp học</option>
          </select>
        </label>
      </div>
      <p v-if="!items.length" class="empty-cell">Không tìm thấy lớp học.</p>
      <div v-if="view === 'grid'" class="table-wrapper">
        <table class="data-table schedule">
          <thead>
            <tr>
              <th>Tiết</th>
              <th v-for="day in days" :key="day.day" :colspan="day.lanes.length">Thứ {{ day.day }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(time, i) in times" :key="time">
              <th scope="row">Tiết {{ i + 1 }}<br>{{ time }}</th>
              <template v-for="day in days" :key="day.day">
                <template v-for="(lane, j) in day.lanes" :key="j">
                  <td v-if="lane[i] !== null" :rowspan="lane[i]?.span || 1">
                    <article v-for="item in lane[i]?.classes" :key="item.id">
                      <strong><button class="detail-link" @click="detail = { kind: 'timetable', id: item.id }">{{ item.class_name }}</button></strong>
                      <div><button class="detail-link" @click="detail = { kind: 'subject', id: item.subject_id }">{{ item.label }}</button></div>
                      <p>Phòng {{ item.room_no }} · {{ item.student_count }}/{{ item.seats }} chỗ · tiết {{ item.start_lesson }}–{{ item.end_lesson }}</p>
                      <RouterLink class="btn btn-secondary btn-sm" :to="{ name: 'user-timetable-edit', params: { id: item.id } }">Sửa</RouterLink>
                      <button class="btn btn-danger-soft btn-sm" @click="remove(item)">Xóa</button>
                    </article>
                  </td>
                </template>
              </template>
            </tr>
          </tbody>
        </table>
      </div>
      <template v-else>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th v-for="title in ['STT', 'Lớp', 'Môn học', 'Giáo viên', 'Thứ', 'Tiết', 'Phòng', 'Sĩ số / chỗ', 'Sửa', 'Xóa']" :key="title">{{ title }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, i) in visible" :key="item.id">
                <td>{{ offset + i + 1 }}</td>
                <td><button class="detail-link" @click="detail = { kind: 'timetable', id: item.id }">{{ item.class_name }}</button></td>
                <td><button class="detail-link" @click="detail = { kind: 'subject', id: item.subject_id }">{{ item.label }}</button></td>
                <td>{{ item.teacher_name }}</td>
                <td>Thứ {{ item.week_day }}</td>
                <td>{{ item.start_lesson }}–{{ item.end_lesson }}</td>
                <td>{{ item.room_no }} – {{ item.building }}</td>
                <td>{{ item.student_count }} / {{ item.seats }}</td>
                <td><RouterLink class="btn btn-secondary btn-sm" :to="{ name: 'user-timetable-edit', params: { id: item.id } }">Sửa</RouterLink></td>
                <td><button class="btn btn-danger-soft btn-sm" @click="remove(item)">Xóa</button></td>
              </tr>
            </tbody>
          </table>
        </div>
        <nav class="pagination" aria-label="Phân trang lớp học">
          <label class="inline-control">Dòng/trang
            <select v-model="size" class="form-control" @change="page = 1">
              <option :value="10">10</option>
              <option :value="20">20</option>
            </select>
          </label>
          <button class="btn btn-secondary btn-sm" :disabled="page === 1" @click="page--">Trang trước</button>
          Trang {{ page }} / {{ pages }}
          <button class="btn btn-secondary btn-sm" :disabled="page === pages" @click="page++">Trang sau</button>
        </nav>
      </template>
    </div>
    <TimetableDetailDialog v-if="detail" v-bind="detail" @close="detail = null" />
  </section>
</template>

<style scoped>
.filters {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 170px), 1fr));
  align-items: end;
  gap: 1rem;
  margin-bottom: 1rem;
}
.filters label { min-width: 0; }
.subject { grid-column: 1 / -2; }
.schedule :is(td, th) { border: 1px solid var(--color-border); padding: 6px; }
.schedule th { text-align: center; }
.schedule td { vertical-align: top; min-width: 100px; }
.schedule td:has(> article) { background: var(--color-primary-soft); }
.schedule article {
  min-width: 145px;
  padding: 9px;
  border-left: 3px solid var(--color-primary);
  border-radius: var(--radius);
  background: var(--color-primary-soft);
  overflow-wrap: anywhere;
  font-size: .83rem;
}
.schedule article + article { margin-top: 6px; }
.schedule strong { color: var(--color-primary-dark); }
.schedule p { margin: 5px 0; }
.pagination { flex-wrap: wrap; }
.detail-link {
  padding: 0;
  border: 0;
  background: none;
  color: inherit;
  font: inherit;
  text-align: left;
  cursor: pointer;
  overflow-wrap: anywhere;
}
.detail-link:is(:hover, :focus-visible) { text-decoration: underline; }
.detail-link::after { content: ' ⓘ'; visibility: hidden; }
.detail-link:is(:hover, :focus-visible)::after { visibility: visible; }
@media (max-width: 440px) {
  .subject { grid-column: auto; }
}
</style>
