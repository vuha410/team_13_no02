<script setup>
import HomeMenu from '@/components/HomeMenu.vue'
import { auth } from '@/services/auth'
import { MENU } from '@/config/menu'
</script>

<template>
  <section>
    <h1>Trang chủ giáo vụ</h1>
    <p>Xin chào <strong>{{ auth.account?.name }}</strong>.</p>
    <HomeMenu :items="MENU.user" />
  </section>
</template>
