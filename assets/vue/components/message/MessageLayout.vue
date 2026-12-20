<template>
  <div class="message-layout flex flex-col md:flex-row">
    <div class="sidebar hidden md:block md:w-1/4">
      <UserProfileCard />
    </div>
    <div class="content flex-grow w-full">
      <router-view></router-view>
    </div>
  </div>
</template>
<script setup>
import UserProfileCard from "../user/UserProfileCard.vue"
</script>
