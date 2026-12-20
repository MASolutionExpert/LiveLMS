<template>
  <div class="flex flex-col md:flex-row gap-4">
    <div class="md:basis-1/3 lg:basis-1/4 2xl:basis-1/6 flex flex-col">
      <UserProfileCard />
    </div>
    <div class="md:basis-2/3 lg:basis-3/4 2xl:basis-5/6">
      <h2
        v-text="t('My files')"
        class="me-auto"
      />
      <hr />
      <router-view></router-view>
    </div>
  </div>
</template>
<script setup>
import UserProfileCard from "../user/UserProfileCard.vue"
import { useI18n } from "vue-i18n"
const { t } = useI18n()
</script>
