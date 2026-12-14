<script setup>
import AppIcon from '@/components/AppIcon.vue'
import HomeMenu from '@/components/HomeMenu.vue'
import { auth } from '@/services/auth'
import { MENU } from '@/config/menu'
</script>

<template>
  <section>
    <header class="page-header">
      <div class="page-heading">
        <span class="page-icon"><AppIcon name="home" :size="26" /></span>
        <div>
          <h1>Trang chủ quản trị</h1>
          <p class="page-subtitle">Xin chào <strong>{{ auth.account?.login_id }}</strong>.</p>
        </div>
      </div>
    </header>
    <HomeMenu :items="MENU.admin" />
  </section>
</template>
