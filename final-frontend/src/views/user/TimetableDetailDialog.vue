<script setup>
import { onMounted, onBeforeUnmount, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import { loadSession } from '@/services/auth'

const props = defineProps({ kind: { type: String, required: true }, id: { type: Number, required: true } })
const emit = defineEmits(['close'])
const router = useRouter()
const isClass = props.kind === 'timetable'
const dialog = ref(null)
const detail = ref(null)
const error = ref('')
const request = new AbortController()
let backdropPress = false

function onBackdropClick(event) {
  // A drag across the dialog boundary can also target the dialog itself.
  if (!backdropPress) return
  const rect = dialog.value.getBoundingClientRect()
  if (event.clientX < rect.left || event.clientX >= rect.right ||
      event.clientY < rect.top || event.clientY >= rect.bottom) {
    emit('close')
  }
}

onMounted(async () => {
  dialog.value.showModal()
  const { signal } = request
  try {
    const response = await api.get(`/app/controller/${props.kind}.php`, { id: props.id }, {
      signal, skipUnauthorizedHandler: true,
    })
    if (signal.aborted) return
    // Another tab can switch the shared session to the admin subject API.
    if (!isClass && !Array.isArray(response.data?.classes)) {
      const account = await loadSession(true)
      if (signal.aborted) return
      if (account?.role === 'user') {
        error.value = 'Dữ liệu môn học không hợp lệ.'
      } else {
        await router.replace({ name: 'login' })
      }
      return
    }
    detail.value = response.data
  } catch (err) {
    if (signal.aborted) return
    if (err.isAuthError) {
      await loadSession(true)
      if (!signal.aborted) await router.replace({ name: 'login' })
    } else {
      error.value = err.isNetworkError ? 'Không thể kết nối đến máy chủ.' : err.message
    }
  }
})

onBeforeUnmount(() => {
  request.abort()
  dialog.value.close()
})
</script>

<template>
  <dialog ref="dialog" aria-labelledby="detail-title" @cancel.prevent="emit('close')"
    @pointerdown="backdropPress = $event.target === dialog" @click.self="onBackdropClick">
    <div class="content">
      <header>
        <h2 id="detail-title">{{ isClass ? 'Chi tiết lớp học' : 'Chi tiết môn học' }}</h2>
        <button class="close" aria-label="Đóng" @click="emit('close')">×</button>
      </header>
      <div class="body">
        <p v-if="error" role="alert" class="alert alert-error">{{ error }}</p>
        <p v-else-if="!detail" role="status">Đang tải…</p>
        <template v-else>
          <dl>
            <template v-if="isClass">
              <dt>Lớp môn học</dt><dd>{{ detail.class_name }}</dd>
            </template>
            <dt>Môn học</dt><dd>{{ detail.label }}</dd>
            <dt>Giáo viên phụ trách</dt><dd>{{ detail.teacher_name }}</dd>
            <template v-if="!isClass">
              <dt>Số tín chỉ</dt><dd>{{ detail.credits }}</dd>
              <dt>Số sinh viên</dt><dd>{{ detail.student_count }}</dd>
            </template>
            <dt>Hình thức thi</dt><dd>{{ detail.exam_type_label }}</dd>
            <template v-if="isClass">
              <dt>Thời gian</dt>
              <dd>Thứ {{ detail.week_day }}, tiết {{ detail.start_lesson }}–{{ detail.end_lesson }} ({{ detail.start_time }}–{{ detail.end_time }})</dd>
              <dt>Phòng học</dt><dd>{{ detail.room_no }} – {{ detail.building }}</dd>
              <dt>Sĩ số / số chỗ</dt><dd>{{ detail.student_count }} / {{ detail.seats }} (trống {{ detail.free_seats }} chỗ)</dd>
              <dt>Thiết bị phòng</dt><dd>{{ detail.room_devices.join(', ') || '—' }}</dd>
              <dt>Thiết bị môn yêu cầu</dt><dd>{{ detail.device_names.join(', ') || '—' }}</dd>
              <dt>Người xếp lịch</dt><dd>{{ detail.scheduled_by }}</dd>
              <dt>Cập nhật lần cuối</dt><dd>{{ detail.updated }}</dd>
            </template>
            <template v-else>
              <dt>Thông tin ngắn gọn</dt><dd>{{ detail.description || '—' }}</dd>
              <dt>Thiết bị yêu cầu</dt><dd>{{ detail.device_names.join(', ') || '—' }}</dd>
            </template>
          </dl>
          <template v-if="!isClass">
            <h3>Các lớp đã xếp ({{ detail.classes.length }} lớp, {{ detail.total_students }} / {{ detail.student_count }} sinh viên)</h3>
            <div class="table-wrapper">
              <table class="data-table">
                <thead><tr><th>Lớp</th><th>Thứ</th><th>Tiết</th><th>Phòng</th><th>Sĩ số</th></tr></thead>
                <tbody>
                  <tr v-for="row in detail.classes" :key="row.id">
                    <td>{{ row.class_name }}</td>
                    <td>{{ row.week_day }}</td>
                    <td>{{ row.start_lesson }}–{{ row.end_lesson }}</td>
                    <td>{{ row.room_no }}</td>
                    <td>{{ row.student_count }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </template>
        </template>
      </div>
      <footer>
        <RouterLink v-if="detail && isClass" class="btn btn-primary" :to="{ name: 'user-timetable-edit', params: { id } }">Sửa</RouterLink>
        <button class="btn btn-secondary" @click="emit('close')">Đóng</button>
      </footer>
    </div>
  </dialog>
</template>

<style scoped>
dialog {
  margin: auto;
  padding: 0;
  border: none;
  border-radius: var(--radius);
  width: min(640px, 94vw);
  color: var(--color-text);
  box-shadow: var(--shadow-panel);
}
dialog::backdrop { background: rgb(15 23 42 / 50%); }
.content { display: flex; flex-direction: column; max-height: 90dvh; }
header, footer { display: flex; align-items: center; gap: .75rem; padding: .85rem 1.25rem; }
header { justify-content: space-between; border-bottom: 1px solid var(--color-border); }
footer { justify-content: flex-end; border-top: 1px solid var(--color-border); }
.close { border: none; background: none; font-size: 1.5rem; cursor: pointer; color: var(--color-muted); }
h2 { font-size: 1.15rem; margin: 0; }
h3 { font-size: 1rem; margin: 1.25rem 0 .6rem; }
.body { padding: 1.25rem; overflow: auto; overflow-wrap: anywhere; }
dl { margin: 0; display: grid; grid-template-columns: 36% 1fr; gap: .8rem; }
dt { color: var(--color-muted); }
dd { margin: 0; font-weight: 500; white-space: pre-line; }
@media (max-width: 520px) {
  .body, header, footer { padding: .8rem; }
  dl { gap: .65rem; font-size: .875rem; }
  .data-table :is(th, td) { padding: .45rem .25rem; font-size: .75rem; }
}
</style>
