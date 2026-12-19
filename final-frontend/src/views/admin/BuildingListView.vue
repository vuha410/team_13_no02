<script setup>
import { onMounted, ref } from 'vue'
import api from '../../services/api'
import AppIcon from '@/components/AppIcon.vue'

const endpoint = '/app/controller/building.php'
const keyword = ref('')
const appliedKeyword = ref('')
const perPage = ref(10)
const pagination = ref({ page: 1, total: 0, total_pages: 1 })
const buildings = ref([])
const loading = ref(false)
const deleting = ref(false)
const error = ref('')
const notice = ref('')

async function load(page = 1) {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get(endpoint, {
      keyword: appliedKeyword.value,
      page,
      per_page: perPage.value,
    })
    buildings.value = data.items
    pagination.value = data.pagination
  } catch (err) {
    error.value = err.errors?.keyword || err.message
  } finally {
    loading.value = false
  }
}

function search() {
  notice.value = ''
  appliedKeyword.value = keyword.value.trim()
  return load()
}

function changePageSize() {
  notice.value = ''
  return load()
}

function shortenNote(note) {
  return Array.from(note ?? '').slice(0, 50).join('')
}

async function removeBuilding(building) {
  if (loading.value || deleting.value ||
      !window.confirm(`Bạn có chắc chắn muốn xóa giảng đường ${building.code} – ${building.name}?`)) {
    return
  }

  deleting.value = true
  error.value = ''
  notice.value = ''
  try {
    const result = await api.delete(endpoint, { id: building.id })
    notice.value = result.message
    await load(pagination.value.page)
  } catch (err) {
    error.value = err.message
  } finally {
    deleting.value = false
  }
}

onMounted(() => load())
</script>

<template>
  <section aria-labelledby="building-list-title" :aria-busy="loading || deleting">
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="building" :size="26" /></span>
        <div>
          <h1 id="building-list-title">Tìm kiếm giảng đường</h1>
          <p class="page-subtitle">Tra cứu theo mã, tên hoặc ghi chú của giảng đường.</p>
        </div>
      </div>
      <RouterLink :to="{ name: 'admin-buildings-register' }" class="btn btn-primary">
        <AppIcon name="plus" :size="18" />Đăng ký giảng đường
      </RouterLink>
    </header>

    <form class="panel search-form" @submit.prevent="search">
      <div class="form-field search-field">
        <label class="form-label" for="building-keyword">Từ khóa</label>
        <input
          id="building-keyword"
          v-model="keyword"
          class="form-control"
          maxlength="100"
          placeholder="Nhập mã, tên hoặc ghi chú"
          :disabled="loading || deleting"
        >
      </div>
      <button class="btn btn-primary" :disabled="loading || deleting"><AppIcon name="search" :size="18" />Tìm kiếm</button>
    </form>

    <p v-if="error" class="alert alert-error" role="alert">{{ error }}</p>
    <p v-if="notice" class="alert alert-success" role="status">{{ notice }}</p>

    <div class="panel">
      <div class="table-toolbar">
        <p>Số giảng đường tìm thấy: <span class="total-pill">{{ pagination.total }}</span></p>
        <div class="inline-control">
          <label for="building-page-size">Số dòng mỗi trang</label>
          <select
            id="building-page-size"
            v-model.number="perPage"
            class="form-control"
            :disabled="loading || deleting"
            @change="changePageSize"
          >
            <option :value="10">10</option>
            <option :value="20">20</option>
          </select>
        </div>
      </div>

      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">STT</th>
              <th scope="col">Mã</th>
              <th scope="col">Tên giảng đường</th>
              <th scope="col" class="col-number">Số tầng</th>
              <th scope="col" class="col-number">Số phòng</th>
              <th scope="col">Ghi chú</th>
              <th scope="col" class="col-actions">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading">
              <td colspan="7" class="empty-cell" role="status">Đang tải danh sách…</td>
            </tr>
            <tr v-else-if="!error && buildings.length === 0">
              <td colspan="7" class="empty-cell">Không tìm thấy giảng đường.</td>
            </tr>
            <tr v-for="(building, index) in buildings" :key="building.id">
              <td>{{ (pagination.page - 1) * pagination.per_page + index + 1 }}</td>
              <td><span class="code-pill">{{ building.code }}</span></td>
              <td class="text-strong">{{ building.name }}</td>
              <td class="col-number">{{ building.floors }}</td>
              <td class="col-number"><span class="count-pill">{{ building.room_count }}</span></td>
              <td class="note-cell" :title="building.note || undefined">
                <span v-if="building.note">{{ shortenNote(building.note) }}</span>
                <span v-else class="text-muted">—</span>
              </td>
              <td class="col-actions">
                <RouterLink :to="{ name: 'admin-buildings-edit', params: { id: building.id } }" class="btn btn-secondary btn-sm">
                  Sửa
                </RouterLink>
                <button
                  type="button"
                  class="btn btn-danger-soft btn-sm"
                  :disabled="loading || deleting"
                  @click="removeBuilding(building)"
                >
                  Xóa
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <nav v-if="pagination.total_pages > 1" class="pagination" aria-label="Phân trang giảng đường">
        <button
          type="button"
          class="btn btn-secondary btn-sm"
          :disabled="loading || deleting || pagination.page === 1"
          @click="load(pagination.page - 1)"
        >
          Trang trước
        </button>
        <span>Trang {{ pagination.page }} / {{ pagination.total_pages }}</span>
        <button
          type="button"
          class="btn btn-secondary btn-sm"
          :disabled="loading || deleting || pagination.page === pagination.total_pages"
          @click="load(pagination.page + 1)"
        >
          Trang sau
        </button>
      </nav>
    </div>
  </section>
</template>

<style scoped>
.search-form {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 12px;
}

.search-field {
  flex: 1 1 260px;
}

.note-cell {
  max-width: 260px;
  overflow-wrap: anywhere;
}
</style>
