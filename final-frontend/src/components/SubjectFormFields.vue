<script setup>
import { computed } from 'vue'
import { SUBJECT_CREDITS, SUBJECT_EXAM_TYPES } from '@/config/subject'

const props = defineProps({
  modelValue: { type: Object, required: true },
  schoolYears: { type: Array, default: () => [] },
  semesters: { type: Array, default: () => [] },
  devices: { type: Array, default: () => [] },
  errors: { type: Object, default: () => ({}) },
  disabled: { type: Boolean, default: false },
  catalogLoading: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue'])

function updateField(field, value) {
  emit('update:modelValue', {
    ...props.modelValue,
    [field]: value,
  })
}

const selectedDeviceCodes = computed({
  get: () => (Array.isArray(props.modelValue.device_codes) ? props.modelValue.device_codes : []),
  set: (value) => updateField('device_codes', value),
})
</script>

<template>
  <div class="form-stack">
    <div class="form-grid">
      <div class="form-field">
        <label class="form-label" for="school_year_code">Năm học</label>
        <select
          id="school_year_code"
          class="form-control"
          :value="String(modelValue.school_year_code ?? '')"
          :disabled="disabled || catalogLoading"
          :aria-invalid="errors.school_year_code ? 'true' : undefined"
          :aria-describedby="errors.school_year_code ? 'school_year_code-error' : undefined"
          @change="updateField('school_year_code', $event.target.value)"
        >
          <option value="">Chọn năm học</option>
          <option v-for="year in schoolYears" :key="year.code" :value="year.code">
            {{ year.name }}
          </option>
        </select>
        <span v-if="errors.school_year_code" id="school_year_code-error" class="field-error" role="alert">
          {{ errors.school_year_code }}
        </span>
      </div>

      <div class="form-field">
        <label class="form-label" for="semester_code">Kỳ học</label>
        <select
          id="semester_code"
          class="form-control"
          :value="String(modelValue.semester_code ?? '')"
          :disabled="disabled || catalogLoading"
          :aria-invalid="errors.semester_code ? 'true' : undefined"
          :aria-describedby="errors.semester_code ? 'semester_code-error' : undefined"
          @change="updateField('semester_code', $event.target.value)"
        >
          <option value="">Chọn kỳ học</option>
          <option v-for="semester in semesters" :key="semester.code" :value="semester.code">
            {{ semester.name }}
          </option>
        </select>
        <span v-if="errors.semester_code" id="semester_code-error" class="field-error" role="alert">
          {{ errors.semester_code }}
        </span>
      </div>

      <div class="form-field">
        <label class="form-label" for="name">Tên môn học</label>
        <input
          id="name"
          class="form-control"
          type="text"
          maxlength="100"
          placeholder="Ví dụ: Lập trình Web"
          :value="modelValue.name ?? ''"
          :disabled="disabled"
          :aria-invalid="errors.name ? 'true' : undefined"
          :aria-describedby="errors.name ? 'name-error' : undefined"
          @input="updateField('name', $event.target.value)"
        />
        <span v-if="errors.name" id="name-error" class="field-error" role="alert">
          {{ errors.name }}
        </span>
      </div>

      <div class="form-field">
        <label class="form-label" for="teacher_name">Giáo viên phụ trách</label>
        <input
          id="teacher_name"
          class="form-control"
          type="text"
          maxlength="100"
          placeholder="Nhập họ tên giáo viên"
          :value="modelValue.teacher_name ?? ''"
          :disabled="disabled"
          :aria-invalid="errors.teacher_name ? 'true' : undefined"
          :aria-describedby="errors.teacher_name ? 'teacher_name-error' : undefined"
          @input="updateField('teacher_name', $event.target.value)"
        />
        <span v-if="errors.teacher_name" id="teacher_name-error" class="field-error" role="alert">
          {{ errors.teacher_name }}
        </span>
      </div>

      <div class="form-field">
        <label class="form-label" for="credits">Số tín chỉ</label>
        <select
          id="credits"
          class="form-control"
          :value="String(modelValue.credits ?? '')"
          :disabled="disabled"
          :aria-invalid="errors.credits ? 'true' : undefined"
          :aria-describedby="errors.credits ? 'credits-error' : undefined"
          @change="updateField('credits', $event.target.value)"
        >
          <option value="">Chọn số tín chỉ</option>
          <option v-for="credit in SUBJECT_CREDITS" :key="credit" :value="String(credit)">
            {{ credit }}
          </option>
        </select>
        <span v-if="errors.credits" id="credits-error" class="field-error" role="alert">
          {{ errors.credits }}
        </span>
      </div>

      <div class="form-field">
        <label class="form-label" for="student_count">Số sinh viên</label>
        <input
          id="student_count"
          class="form-control"
          type="number"
          min="1"
          max="1000"
          step="1"
          placeholder="1 - 1000"
          :value="modelValue.student_count ?? ''"
          :disabled="disabled"
          :aria-invalid="errors.student_count ? 'true' : undefined"
          :aria-describedby="errors.student_count ? 'student_count-error' : undefined"
          @input="updateField('student_count', $event.target.value)"
        />
        <span v-if="errors.student_count" id="student_count-error" class="field-error" role="alert">
          {{ errors.student_count }}
        </span>
      </div>

      <div class="form-field">
        <label class="form-label" for="exam_type">Hình thức thi</label>
        <select
          id="exam_type"
          class="form-control"
          :value="String(modelValue.exam_type ?? '')"
          :disabled="disabled"
          :aria-invalid="errors.exam_type ? 'true' : undefined"
          :aria-describedby="errors.exam_type ? 'exam_type-error' : undefined"
          @change="updateField('exam_type', $event.target.value)"
        >
          <option value="">Chọn hình thức thi</option>
          <option v-for="examType in SUBJECT_EXAM_TYPES" :key="examType.value" :value="String(examType.value)">
            {{ examType.label }}
          </option>
        </select>
        <span v-if="errors.exam_type" id="exam_type-error" class="field-error" role="alert">
          {{ errors.exam_type }}
        </span>
      </div>
    </div>

    <div class="form-field">
      <label class="form-label" for="description">Thông tin ngắn gọn</label>
      <textarea
        id="description"
        class="form-control"
        rows="4"
        maxlength="500"
        placeholder="Nhập mô tả ngắn gọn về môn học (tối đa 500 ký tự)"
        :value="modelValue.description ?? ''"
        :disabled="disabled"
        :aria-invalid="errors.description ? 'true' : undefined"
        :aria-describedby="errors.description ? 'description-error' : undefined"
        @input="updateField('description', $event.target.value)"
      ></textarea>
      <span v-if="errors.description" id="description-error" class="field-error" role="alert">
        {{ errors.description }}
      </span>
    </div>

    <div class="form-field">
      <span class="form-label">Thiết bị yêu cầu</span>
      <div class="checkbox-group device-group" :aria-describedby="errors.device_codes ? 'device_codes-error' : undefined">
        <label v-for="device in devices" :key="device.code" class="checkbox-item device-option">
          <input
            v-model="selectedDeviceCodes"
            type="checkbox"
            :value="device.code"
            :disabled="disabled || catalogLoading"
          />
          <span>{{ device.name }}</span>
        </label>
      </div>
      <span v-if="errors.device_codes" id="device_codes-error" class="field-error" role="alert">
        {{ errors.device_codes }}
      </span>
    </div>
  </div>
</template>

<style scoped>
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
