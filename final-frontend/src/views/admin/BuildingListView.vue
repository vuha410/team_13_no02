<script setup>
import { onMounted, ref } from 'vue'
import api from '../../services/api'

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
    <h1 id="building-list-title">Tìm kiếm giảng đường</h1>
    <form class="toolbar" @submit.prevent="search">
      <label for="building-keyword">Từ khóa</label>
      <input id="building-keyword" v-model="keyword" maxlength="100" :disabled="loading || deleting">
      <button :disabled="loading || deleting">Tìm kiếm</button>
      <RouterLink :to="{ name: 'admin-buildings-register' }">Đăng ký giảng đường</RouterLink>
    </form>

    <p v-if="error" role="alert">{{ error }}</p>
    <p v-if="notice" role="status">{{ notice }}</p>
    <p v-if="loading" role="status">Đang tải danh sách…</p>

    <div class="toolbar">
      <p>Số giảng đường tìm thấy: {{ pagination.total }}</p>
      <label for="building-page-size">Số dòng mỗi trang</label>
      <select id="building-page-size" v-model.number="perPage" :disabled="loading || deleting" @change="changePageSize">
        <option :value="10">10</option>
        <option :value="20">20</option>
      </select>
    </div>

    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th scope="col">STT</th>
            <th scope="col">Mã</th>
            <th scope="col">Tên giảng đường</th>
            <th scope="col">Số tầng</th>
            <th scope="col">Số phòng</th>
            <th scope="col">Ghi chú</th>
            <th scope="col">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!loading && !error && buildings.length === 0">
            <td colspan="7">Không tìm thấy giảng đường.</td>
          </tr>
          <tr v-for="(building, index) in buildings" :key="building.id">
            <td>{{ (pagination.page - 1) * pagination.per_page + index + 1 }}</td>
            <td>{{ building.code }}</td>
            <td>{{ building.name }}</td>
            <td>{{ building.floors }}</td>
            <td>{{ building.room_count }}</td>
            <td :title="building.note || undefined">{{ shortenNote(building.note) }}</td>
            <td>
              <button type="button" :disabled="loading || deleting" @click="removeBuilding(building)">Xóa</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <nav v-if="pagination.total_pages > 1" class="toolbar" aria-label="Phân trang giảng đường">
      <button type="button" :disabled="loading || deleting || pagination.page === 1" @click="load(pagination.page - 1)">
        Trang trước
      </button>
      <span>Trang {{ pagination.page }} / {{ pagination.total_pages }}</span>
      <button
        type="button"
        :disabled="loading || deleting || pagination.page === pagination.total_pages"
        @click="load(pagination.page + 1)"
      >
        Trang sau
      </button>
    </nav>
  </section>
</template>

<style scoped>
.toolbar {
  align-items: center;
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  margin-block: 1rem;
}

.table-scroll {
  overflow-x: auto;
}

table {
  border-collapse: collapse;
  text-align: left;
  width: 100%;
}

th,
td {
  border-bottom: 1px solid #d1d5db;
  padding: 0.625rem;
}
</style>
