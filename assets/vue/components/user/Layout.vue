<template>
  <div class="flex flex-col md:flex-row gap-4 w-full">
    <div class="flex flex-col w-full md:w-1/5">
      <UserProfileCard />
    </div>
    <div class="flex-grow w-full md:w-4/5">
      <router-view />
    </div>
  </div>
</template>
<script setup>
import UserProfileCard from "../user/UserProfileCard.vue"
</script>
