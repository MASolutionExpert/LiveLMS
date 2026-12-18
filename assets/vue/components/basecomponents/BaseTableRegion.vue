<script setup>
defineProps({
  label: { type: String, required: true },
})
</script>

<template>
  <div
    :aria-label="label"
    class="min-w-0 max-w-full overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2"
    role="region"
    tabindex="0"
  >
    <slot />
  </div>
</template>
