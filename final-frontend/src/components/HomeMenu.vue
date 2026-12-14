<script setup>
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'

defineProps({
  items: { type: Array, required: true },
})

const router = useRouter()
const hasRoute = (path) => router.getRoutes().some((route) => route.path === path)
</script>

<template>
  <ul class="cards">
    <li v-for="(item, index) in items" :key="item.to">
      <RouterLink v-if="hasRoute(item.to)" class="card" :class="`tone-${index % 4}`" :to="item.to">
        <span class="card-icon"><AppIcon :name="item.icon || 'list'" :size="24" /></span>
        <strong>{{ item.label }}</strong>
        <span class="card-hint">{{ item.hint }}</span>
        <span class="card-arrow" aria-hidden="true">→</span>
      </RouterLink>
      <div v-else class="card card-disabled" title="Chức năng chưa triển khai">
        <span class="card-icon"><AppIcon :name="item.icon || 'list'" :size="24" /></span>
        <strong>{{ item.label }}</strong>
        <span class="card-hint">Chưa triển khai</span>
      </div>
    </li>
  </ul>
</template>

<style scoped>
.cards {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
  gap: 1rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.card {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  height: 100%;
  padding: 1.1rem 1.2rem 1.2rem;
  overflow: hidden;
  border: 1px solid #e6e9f2;
  border-radius: var(--radius-card);
  background: #ffffff;
  box-shadow: var(--shadow-panel);
  color: var(--color-text);
  text-decoration: none;
  transition: transform 0.18s, box-shadow 0.18s, border-color 0.18s;
}

.card::before {
  position: absolute;
  inset: 0 0 auto;
  height: 4px;
  background: var(--tone-gradient);
  content: '';
}

.card-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 46px;
  height: 46px;
  margin-bottom: 0.45rem;
  border-radius: 12px;
  background: var(--tone-soft);
  color: var(--tone-color);
}

.card strong {
  font-size: 1.05rem;
}

.card-hint {
  color: var(--color-muted);
  font-size: 0.85rem;
}

.card-arrow {
  position: absolute;
  top: 1.1rem;
  right: 1.1rem;
  color: var(--tone-color);
  font-weight: 700;
  opacity: 0;
  transform: translateX(-4px);
  transition: opacity 0.18s, transform 0.18s;
}

a.card:hover {
  border-color: transparent;
  box-shadow: 0 16px 32px -16px var(--tone-shadow);
  transform: translateY(-3px);
}

a.card:hover .card-arrow {
  opacity: 1;
  transform: none;
}

.tone-0 {
  --tone-color: #2563eb;
  --tone-soft: #dbeafe;
  --tone-shadow: rgba(37, 99, 235, 0.55);
  --tone-gradient: linear-gradient(90deg, #2563eb, #60a5fa);
}

.tone-1 {
  --tone-color: #7c3aed;
  --tone-soft: #ede9fe;
  --tone-shadow: rgba(124, 58, 237, 0.55);
  --tone-gradient: linear-gradient(90deg, #7c3aed, #c084fc);
}

.tone-2 {
  --tone-color: #0d9488;
  --tone-soft: #ccfbf1;
  --tone-shadow: rgba(13, 148, 136, 0.55);
  --tone-gradient: linear-gradient(90deg, #0d9488, #5eead4);
}

.tone-3 {
  --tone-color: #d97706;
  --tone-soft: #fef3c7;
  --tone-shadow: rgba(217, 119, 6, 0.55);
  --tone-gradient: linear-gradient(90deg, #d97706, #fbbf24);
}

.card-disabled {
  --tone-color: #9ca3af;
  --tone-soft: #f3f4f6;
  --tone-gradient: #e5e7eb;
  background: #fbfbfd;
  box-shadow: none;
  color: #9ca3af;
  cursor: not-allowed;
}
</style>
