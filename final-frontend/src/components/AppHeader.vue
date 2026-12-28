<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { auth, logout } from '@/services/auth'
import { getApiBaseUrl } from '@/services/api'
import { MENU, PROFILE_ITEM } from '@/config/menu'
import AppIcon from '@/components/AppIcon.vue'

const router = useRouter()
const open = ref(false)
const menuRoot = ref(null)
const avatarFailed = ref(false)

const account = computed(() => auth.account)
const isAdmin = computed(() => account.value?.role === 'admin')
const displayName = computed(() =>
  isAdmin.value ? account.value?.login_id : account.value?.name,
)

// Admin never has an avatar. A user uses web/avatar/{users.avatar}; empty or a
// broken image falls back to the default icon.
const avatarUrl = computed(() => {
  const file = account.value?.avatar
  if (isAdmin.value || !file || avatarFailed.value) {
    return null
  }
  return `${getApiBaseUrl()}/web/avatar/${encodeURIComponent(file)}`
})

// A new avatar from the profile screen gets its own chance to load.
watch(() => account.value?.avatar, () => { avatarFailed.value = false })

const menuItems = computed(() => (account.value ? MENU[account.value.role] ?? [] : []))
const hasRoute = (path) => router.getRoutes().some((route) => route.path === path)
const profileReady = computed(() => !isAdmin.value && hasRoute(PROFILE_ITEM.to))

function toggle() {
  open.value = !open.value
}

function onDocumentClick(event) {
  if (open.value && menuRoot.value && !menuRoot.value.contains(event.target)) {
    open.value = false
  }
}

function onKeydown(event) {
  if (event.key === 'Escape') {
    open.value = false
  }
}

async function onLogout() {
  open.value = false
  await logout()
  router.replace({ name: 'login' })
}

onMounted(() => {
  document.addEventListener('click', onDocumentClick)
  document.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', onDocumentClick)
  document.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <header class="header">
    <div class="header-inner">
      <RouterLink class="brand" :to="isAdmin ? '/admin' : '/user'">
        <span class="brand-logo"><AppIcon name="building" :size="20" /></span>
        <span class="brand-text">Quản lý giảng đường</span>
      </RouterLink>

      <nav class="nav" aria-label="Menu chính">
        <template v-for="item in menuItems" :key="item.to">
          <RouterLink v-if="hasRoute(item.to)" class="nav-link" :to="item.to">
            {{ item.label }}
          </RouterLink>
          <span v-else class="nav-link nav-link-disabled" title="Chức năng chưa triển khai">
            {{ item.label }}
          </span>
        </template>
      </nav>

      <div v-if="account" ref="menuRoot" class="account">
        <button
          type="button"
          class="account-button"
          aria-haspopup="menu"
          :aria-expanded="open"
          @click="toggle"
        >
          <span class="avatar" aria-hidden="true">
            <img v-if="avatarUrl" :src="avatarUrl" alt="" @error="avatarFailed = true" />
            <svg v-else viewBox="0 0 32 32" focusable="false">
              <circle cx="16" cy="12" r="6" />
              <path d="M4 32c0-7 5-12 12-12s12 5 12 12z" />
            </svg>
          </span>
          <span class="account-name">{{ displayName }}</span>
          <span class="caret" aria-hidden="true">▾</span>
        </button>

        <ul v-if="open" class="dropdown" role="menu">
          <li class="dropdown-time" role="presentation">
            Đăng nhập lúc {{ account.login_at || '—' }}
          </li>
          <li v-if="!isAdmin" role="none">
            <RouterLink
              v-if="profileReady"
              class="dropdown-item"
              role="menuitem"
              :to="PROFILE_ITEM.to"
              @click="open = false"
            >
              {{ PROFILE_ITEM.label }}
            </RouterLink>
            <span
              v-else
              class="dropdown-item dropdown-item-disabled"
              role="menuitem"
              aria-disabled="true"
              title="Chức năng chưa triển khai"
            >
              {{ PROFILE_ITEM.label }}
            </span>
          </li>
          <li role="none">
            <button type="button" class="dropdown-item" role="menuitem" @click="onLogout">
              Logout
            </button>
          </li>
        </ul>
      </div>
    </div>
  </header>
</template>

<style scoped>
.header {
  position: sticky;
  top: 0;
  z-index: 20;
  border-bottom: 1px solid rgba(229, 231, 235, 0.8);
  background: rgba(255, 255, 255, 0.88);
  backdrop-filter: saturate(1.4) blur(10px);
}

.header::after {
  position: absolute;
  inset: auto 0 -1px;
  height: 3px;
  background: var(--gradient-brand);
  content: '';
}

.header-inner {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  max-width: 960px;
  height: 56px;
  margin: 0 auto;
  padding: 0 1rem;
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  font-weight: 800;
  color: var(--color-text);
  text-decoration: none;
  white-space: nowrap;
}

.brand-logo {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: var(--gradient-brand);
  box-shadow: 0 6px 14px -6px rgba(79, 70, 229, 0.7);
  color: #ffffff;
}

.brand-text {
  background: var(--gradient-brand);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.nav {
  display: flex;
  flex: 1;
  gap: 0.25rem;
}

.nav-link {
  padding: 0.4rem 0.8rem;
  border-radius: 999px;
  font-weight: 500;
  transition: background-color 0.15s, color 0.15s;
  color: var(--color-text);
  text-decoration: none;
  font-size: 0.95rem;
}

.nav-link:hover {
  background: var(--color-primary-soft);
  color: var(--color-accent-dark);
}

.nav-link.router-link-active {
  background: var(--gradient-button);
  box-shadow: 0 6px 14px -8px rgba(79, 70, 229, 0.8);
  color: #ffffff;
  font-weight: 600;
}

.nav-link-disabled,
.nav-link-disabled:hover {
  background: none;
  color: #9ca3af;
  cursor: not-allowed;
}

.account {
  position: relative;
}

.account-button {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.25rem 0.5rem;
  border: 0;
  border-radius: 999px;
  background: none;
  font: inherit;
  color: var(--color-text);
  cursor: pointer;
}

.account-button:hover {
  background: var(--color-bg);
}

.avatar {
  display: inline-flex;
  width: 32px;
  height: 32px;
  overflow: hidden;
  border-radius: 50%;
  background: #e0e7ff;
  box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px #c7d2fe;
}

.avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar svg {
  width: 100%;
  height: 100%;
  fill: #818cf8;
}

.account-name {
  max-width: 160px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 0.95rem;
}

.caret {
  font-size: 0.75rem;
  color: var(--color-muted);
}

.dropdown {
  position: absolute;
  right: 0;
  top: calc(100% + 6px);
  z-index: 10;
  min-width: 220px;
  margin: 0;
  padding: 0.25rem 0;
  list-style: none;
  border: 1px solid var(--color-border);
  border-radius: 8px;
  background: #ffffff;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
}

.dropdown-time {
  padding: 0.5rem 0.9rem;
  border-bottom: 1px solid var(--color-border);
  font-size: 0.8rem;
  color: var(--color-muted);
}

.dropdown-item {
  display: block;
  width: 100%;
  padding: 0.55rem 0.9rem;
  border: 0;
  background: none;
  font: inherit;
  font-size: 0.95rem;
  color: var(--color-text);
  text-align: left;
  text-decoration: none;
  cursor: pointer;
}

.dropdown-item:hover {
  background: var(--color-bg);
}

.dropdown-item-disabled,
.dropdown-item-disabled:hover {
  background: none;
  color: #9ca3af;
  cursor: not-allowed;
}

/* Màn hẹp: menu xuống hàng riêng và cuộn ngang, không làm tràn trang (issue #26). */
@media (max-width: 720px) {
  .header-inner {
    flex-wrap: wrap;
    gap: 0.25rem 1rem;
    height: auto;
    padding: 0.5rem 1rem;
  }

  .brand {
    flex: 1;
    min-width: 0;
  }

  .brand-text {
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .nav {
    flex-basis: 100%;
    order: 1;
    overflow-x: auto;
  }

  .nav-link {
    white-space: nowrap;
  }

  .account-name {
    max-width: 120px;
  }
}
</style>
