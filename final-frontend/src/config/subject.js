export const SUBJECT_CREDITS = [1, 2, 3, 4, 5, 6]

export const SUBJECT_EXAM_TYPES = [
  { value: 1, label: 'Tự luận' },
  { value: 2, label: 'Trắc nghiệm' },
  { value: 3, label: 'Vấn đáp' },
  { value: 4, label: 'Thực hành' },
  { value: 5, label: 'Đồ án / Bài tập lớn' },
]

export const SUBJECT_EXAM_TYPE_LABELS = Object.fromEntries(
  SUBJECT_EXAM_TYPES.map((item) => [item.value, item.label]),
)

export function getSubjectExamTypeLabel(examType) {
  return SUBJECT_EXAM_TYPE_LABELS[Number(examType)] || 'Không xác định'
}

export function createEmptySubjectForm() {
  return {
    school_year_code: '',
    semester_code: '',
    name: '',
    teacher_name: '',
    credits: '',
    student_count: '',
    exam_type: '',
    description: '',
    device_codes: [],
  }
}

export function normalizeSubjectNumericInput(raw) {
  const trimmed = String(raw ?? '').trim()
  if (trimmed === '') return ''
  return /^\d+$/.test(trimmed) ? Number(trimmed) : trimmed
}

export function trimSubjectForm(form) {
  return {
    ...form,
    school_year_code: String(form.school_year_code ?? '').trim(),
    semester_code: String(form.semester_code ?? '').trim(),
    name: String(form.name ?? '').trim(),
    teacher_name: String(form.teacher_name ?? '').trim(),
    description: String(form.description ?? '').trim(),
    device_codes: Array.isArray(form.device_codes) ? [...form.device_codes] : [],
  }
}

export function buildSubjectPayload(form) {
  const trimmed = trimSubjectForm(form)
  return {
    school_year_code: trimmed.school_year_code,
    semester_code: trimmed.semester_code,
    name: trimmed.name,
    teacher_name: trimmed.teacher_name,
    credits: normalizeSubjectNumericInput(form.credits),
    student_count: normalizeSubjectNumericInput(form.student_count),
    exam_type: normalizeSubjectNumericInput(form.exam_type),
    description: trimmed.description,
    device_codes: trimmed.device_codes,
  }
}
