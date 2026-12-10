<script setup>
import HomeMenu from '@/components/HomeMenu.vue'
import { auth } from '@/services/auth'
import { MENU } from '@/config/menu'
</script>

<template>
  <section>
    <h1>Trang chủ quản trị</h1>
    <p>Xin chào <strong>{{ auth.account?.login_id }}</strong>.</p>
    <HomeMenu :items="MENU.admin" />
  </section>
</template>
