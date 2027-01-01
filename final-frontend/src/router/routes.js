import { auth, homePathFor, loadSession } from '@/services/auth'

const MainLayout = () => import('@/layouts/MainLayout.vue')
const LoginView = () => import('@/views/auth/LoginView.vue')
const ForgotPasswordView = () => import('@/views/auth/ForgotPasswordView.vue')
const AdminHomeView = () => import('@/views/admin/AdminHomeView.vue')
const UserHomeView = () => import('@/views/user/UserHomeView.vue')

// Placeholder for '/', the guard always redirects away from it.
const Empty = { render: () => null }

/**
 * Route table. `meta.role` restricts a route (and its children) to one role,
 * `meta.guestOnly` is for pages that only make sense when signed out.
 * `meta.loginOnDenied` keeps a wrong role on Login instead of its own home page; the children inherit it.
 *
 * To add a screen, push a child under the admin or user layout route, e.g.
 *   { path: 'classrooms', name: 'admin-classrooms', component: () => import('@/views/admin/ClassroomListView.vue') }
 * The header/home menu entry (src/config/menu.js) turns into a link by itself.
 */
export const routes = [
  { path: '/', name: 'root', component: Empty },
  { path: '/login', name: 'login', component: LoginView, meta: { guestOnly: true } },
  { path: '/forgot-password', name: 'forgot-password', component: ForgotPasswordView, meta: { guestOnly: true } },
  // No12. The guard sends a signed-in user to the profile screen and an admin to the admin home page.
  { path: '/register', name: 'register', component: () => import('@/views/auth/RegisterView.vue'), meta: { guestOnly: true } },
  {
    path: '/admin',
    component: MainLayout,
    meta: { role: 'admin', loginOnDenied: true },
    children: [
      { path: '', name: 'admin-home', component: AdminHomeView },
      { path: 'buildings', name: 'admin-buildings', component: () => import('@/views/admin/BuildingListView.vue') },
      { path: 'buildings/register', name: 'admin-buildings-register', component: () => import('@/views/admin/BuildingRegisterView.vue') },
      {
        path: 'buildings/edit/:id?',
        name: 'admin-buildings-edit',
        component: () => import('@/views/admin/BuildingRegisterView.vue'),
        props: true,
        meta: { loginOnDenied: true },
        beforeEnter: (to) => to.params.id ? true : { name: 'admin-buildings' },
      },
      {
        path: 'classrooms',
        name: 'admin-classrooms',
        component: () => import('@/views/admin/ClassroomListView.vue'),
        meta: { loginOnDenied: true },
      },
      {
        path: 'classrooms/register',
        name: 'admin-classrooms-register',
        component: () => import('@/views/admin/ClassroomRegisterView.vue'),
        meta: { loginOnDenied: true },
      },
      {
        path: 'classrooms/edit/:id?',
        name: 'admin-classrooms-edit',
        component: () => import('@/views/admin/ClassroomRegisterView.vue'),
        props: true,
        meta: { loginOnDenied: true },
        beforeEnter: (to) => (to.params.id ? true : { name: 'admin-classrooms' }),
      },
      {
        path: 'subjects',
        name: 'admin-subjects',
        component: () => import('@/views/admin/SubjectListView.vue'),
        meta: { loginOnDenied: true },
      },
      {
        path: 'subjects/register',
        name: 'admin-subjects-register',
        component: () => import('@/views/admin/SubjectRegisterView.vue'),
        meta: { role: 'admin', loginOnDenied: true },
      },
      {
        path: 'subjects/edit/:id?',
        name: 'admin-subjects-edit',
        component: () => import('@/views/admin/SubjectRegisterView.vue'),
        props: true,
        meta: { role: 'admin', loginOnDenied: true },
        beforeEnter: (to) => (to.params.id ? true : { name: 'admin-subjects' }),
      },
      {
        path: 'users',
        name: 'admin-users',
        component: () => import('@/views/admin/UserListView.vue'),
        meta: { loginOnDenied: true },
      },
    ],
  },
  {
    path: '/user',
    component: MainLayout,
    meta: { role: 'user', loginOnDenied: true },
    children: [
      { path: '', name: 'user-home', component: UserHomeView },
      {
        path: 'timetable/register',
        name: 'user-timetable-register',
        component: () => import('@/views/user/TimetableRegisterView.vue'),
        meta: { loginOnDenied: true },
      },
      {
        path: 'timetable/edit/:id',
        name: 'user-timetable-edit',
        component: () => import('@/views/user/TimetableEditView.vue'),
        props: true,
        meta: { loginOnDenied: true },
      },
      {
        path: 'timetable',
        name: 'user-timetable',
        component: () => import('@/views/user/TimetableListView.vue'),
        meta: { loginOnDenied: true },
      },
      {
        path: 'profile',
        name: 'user-profile',
        component: () => import('@/views/user/ProfileView.vue'),
        meta: { loginOnDenied: true },
      },
    ],
  },
  // Opened from the activation email, whoever is signed in.
  { path: '/activate', name: 'activate', component: () => import('@/views/auth/ActivateView.vue') },
  { path: '/:pathMatch(.*)*', redirect: '/' },
]

/**
 * Client-side guard. It only improves navigation; the PHP API still checks the
 * role on every request. Wrong role or signed out -> Login (spec No1).
 */
export function installGuards(router) {
  router.beforeEach(async (to, from) => {
    await loadSession()
    const role = auth.account?.role ?? null

    if (to.name === 'root') {
      return role ? homePathFor(role) : { name: 'login' }
    }
    if (to.meta.guestOnly) {
      if (to.redirectedFrom?.meta.loginOnDenied || (from.meta.loginOnDenied && role !== from.meta.role)) return true
      if (to.name === 'register' && role === 'user') return { name: 'user-profile' }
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
