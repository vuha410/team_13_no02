import { auth, homePathFor, loadSession } from '@/services/auth'

const MainLayout = () => import('@/layouts/MainLayout.vue')
const LoginView = () => import('@/views/auth/LoginView.vue')
const AdminHomeView = () => import('@/views/admin/AdminHomeView.vue')
const UserHomeView = () => import('@/views/user/UserHomeView.vue')

// Placeholder for '/', the guard always redirects away from it.
const Empty = { render: () => null }

/**
 * Route table. `meta.role` restricts a route (and its children) to one role,
 * `meta.guestOnly` is for pages that only make sense when signed out.
 *
 * To add a screen, push a child under the admin or user layout route, e.g.
 *   { path: 'classrooms', name: 'admin-classrooms', component: () => import('@/views/admin/ClassroomListView.vue') }
 * The header/home menu entry (src/config/menu.js) turns into a link by itself.
 */
export const routes = [
  { path: '/', name: 'root', component: Empty },
  { path: '/login', name: 'login', component: LoginView, meta: { guestOnly: true } },
  {
    path: '/admin',
    component: MainLayout,
    meta: { role: 'admin' },
    children: [
      { path: '', name: 'admin-home', component: AdminHomeView },
      { path: 'buildings', name: 'admin-buildings', component: () => import('@/views/admin/BuildingListView.vue') },
      { path: 'buildings/register', name: 'admin-buildings-register', component: () => import('@/views/admin/BuildingRegisterView.vue') },
      { path: 'classrooms', name: 'admin-classrooms', component: () => import('@/views/admin/ClassroomListView.vue') },
      { path: 'classrooms/register', name: 'admin-classrooms-register', component: () => import('@/views/admin/ClassroomRegisterView.vue') },
    ],
  },
  {
    path: '/user',
    component: MainLayout,
    meta: { role: 'user' },
    children: [
      { path: '', name: 'user-home', component: UserHomeView },
      {
        path: 'timetable/register',
        name: 'user-timetable-register',
        component: () => import('@/views/user/TimetableRegisterView.vue'),
      },
    ],
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

/**
 * Client-side guard. It only improves navigation; the PHP API still checks the
 * role on every request. Wrong role or signed out -> Login (spec No1).
 */
export function installGuards(router) {
  router.beforeEach(async (to) => {
    await loadSession()
    const role = auth.account?.role ?? null

    if (to.name === 'root') {
      return role ? homePathFor(role) : { name: 'login' }
    }
    if (to.meta.guestOnly) {
      // No16 explicitly sends a signed-in admin to Login.
      if (to.redirectedFrom?.name === 'user-timetable-register' && role === 'admin') {
        return true
      }
      return role ? homePathFor(role) : true
    }
    const required = to.matched.map((record) => record.meta.role).find(Boolean)
    if (required && role !== required) {
      return { name: 'login' }
    }
    return true
  })
  return router
}
