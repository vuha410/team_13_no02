import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import { setUnauthorizedHandler } from './services/api'
import { auth, clearSession, homePathFor } from './services/auth'
import './assets/main.css'

// Global 401/403 from any API call (the login form opts out of this handler).
// 401: the session is gone -> Login. 403: wrong role -> own home page.
setUnauthorizedHandler((error) => {
  if (error.status === 403 && auth.account) {
    router.replace(homePathFor(auth.account.role))
    return
  }
  clearSession()
  if (router.currentRoute.value.name !== 'login') {
    router.replace({ name: 'login' })
  }
})

const app = createApp(App)

app.use(router)

app.mount('#app')
