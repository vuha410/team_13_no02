<script setup>
import TimetableRegisterView from './TimetableRegisterView.vue'

defineProps({ id: { type: String, required: true } })
</script>

<template>
  <TimetableRegisterView :key="id" :timetable-id="id" />
</template>
