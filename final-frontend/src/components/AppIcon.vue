<script setup>
// Bộ icon SVG nét mảnh dùng chung (issue #26). Không dùng thư viện ngoài.
// Thêm icon mới: thêm một khóa vào PATHS với danh sách đường vẽ trong khung 24×24.
import { computed } from 'vue'

const PATHS = {
  building: [
    'M3 21h18',
    'M5 21V7l7-4 7 4v14',
    'M9 21v-4h6v4',
    'M9 10h.01M12 10h.01M15 10h.01M9 13.5h.01M12 13.5h.01M15 13.5h.01',
  ],
  classroom: [
    'M3 6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z',
    'M8 21l4-4 4 4',
    'M7 9h6M7 12h9',
  ],
  subject: [
    'M5 4.5A1.5 1.5 0 0 1 6.5 3H19v15H6.5A1.5 1.5 0 0 0 5 19.5z',
    'M5 19.5A1.5 1.5 0 0 0 6.5 21H19',
    'M9 7h6',
  ],
  users: [
    'M5.5 8a3.5 3.5 0 1 0 7 0a3.5 3.5 0 1 0-7 0',
    'M2.5 20a6.5 6.5 0 0 1 13 0',
    'M16 4.5a3.5 3.5 0 0 1 0 7',
    'M18 14.5a6 6 0 0 1 3.5 5.5',
  ],
  user: ['M8 8a4 4 0 1 0 8 0a4 4 0 1 0-8 0', 'M4.5 21a7.5 7.5 0 0 1 15 0'],
  calendar: [
    'M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z',
    'M3 10h18M8 3v4M16 3v4',
  ],
  home: ['M3 11l9-7 9 7', 'M5 10v10h14V10', 'M10 20v-6h4v6'],
  plus: ['M12 5v14M5 12h14'],
  list: ['M9 6h11M9 12h11M9 18h11', 'M4 6h.01M4 12h.01M4 18h.01'],
  search: ['M4 11a7 7 0 1 0 14 0a7 7 0 1 0-14 0', 'M20 20l-3.5-3.5'],
}

const props = defineProps({
  name: { type: String, required: true },
  size: { type: [Number, String], default: 20 },
})

const paths = computed(() => PATHS[props.name] ?? [])
</script>

<template>
  <svg
    class="app-icon"
    :width="size"
    :height="size"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.8"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    focusable="false"
  >
    <path v-for="d in paths" :key="d" :d="d" />
  </svg>
</template>
