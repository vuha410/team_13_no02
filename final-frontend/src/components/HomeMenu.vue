<script setup>
import { useRouter } from 'vue-router'

defineProps({
  items: { type: Array, required: true },
})

const router = useRouter()
const hasRoute = (path) => router.getRoutes().some((route) => route.path === path)
</script>

<template>
  <ul class="cards">
    <li v-for="item in items" :key="item.to">
      <RouterLink v-if="hasRoute(item.to)" class="card" :to="item.to">
        <strong>{{ item.label }}</strong>
        <span>{{ item.hint }}</span>
      </RouterLink>
      <div v-else class="card card-disabled" title="Chức năng chưa triển khai">
        <strong>{{ item.label }}</strong>
        <span>Chưa triển khai</span>
      </div>
    </li>
  </ul>
</template>

<style scoped>
.cards {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  gap: 1rem;
  margin: 1.5rem 0 0;
  padding: 0;
  list-style: none;
}

.card {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  height: 100%;
  padding: 1rem 1.1rem;
  border: 1px solid var(--color-border);
  border-radius: 10px;
  background: #ffffff;
  color: var(--color-text);
  text-decoration: none;
}

.card span {
  font-size: 0.85rem;
  color: var(--color-muted);
}

a.card:hover {
  border-color: var(--color-primary);
  box-shadow: 0 2px 10px rgba(37, 99, 235, 0.12);
}

.card-disabled {
  background: #f9fafb;
  color: #9ca3af;
  cursor: not-allowed;
}
</style>
