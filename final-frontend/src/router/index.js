import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/auth/HomeView.vue'
import ClassroomListView from '../views/admin/ClassroomListView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: HomeView
    },
    {
      path: '/admin/classrooms',
      name: 'admin-classrooms',
      component: ClassroomListView
    }
  ]
})

export default router
