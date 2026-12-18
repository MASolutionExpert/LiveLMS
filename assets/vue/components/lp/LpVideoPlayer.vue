<template>
  <div class="media">
    <video
      ref="element"
      v-bind="$attrs"
      controls
      playsinline
      preload="metadata"
      @error="failed = true"
      @loadedmetadata="failed = false"
      @ratechange="rate = element.playbackRate"
    />
    <div
      v-if="failed"
      class="failure"
      role="alert"
    >
      <span>{{ t("Unable to load video") }}</span>
      <button
        type="button"
        @click="retry"
      >
        {{ t("Retry") }}
      </button>
    </div>
    <div
      v-else
      class="tools"
      dir="ltr"
    >
      <button
        type="button"
        :aria-label="t('Back 10 seconds')"
        @click="seek(-10)"
      >
        −10
      </button>
      <select
        :aria-label="t('Playback speed')"
        :value="rate"
        @change="element.playbackRate = Number($event.target.value)"
      >
        <option
          v-for="speed in speeds"
          :key="speed"
          :value="speed"
        >
          {{ speed }}×
        </option>
      </select>
      <button
        type="button"
        :aria-label="t('Forward 10 seconds')"
        @click="seek(10)"
      >
        +10
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref } from "vue"
import { useI18n } from "vue-i18n"

defineOptions({ inheritAttrs: false })
const { t } = useI18n()
const element = ref(null)
const rate = ref(1)
const failed = ref(false)
const speeds = [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2]

function seek(delta) {
  const media = element.value
  if (Number.isFinite(media.duration)) {
    media.currentTime = Math.min(media.duration, Math.max(0, media.currentTime + delta))
  }
}

function retry() {
  failed.value = false
  element.value.load()
}
defineExpose({ element })
</script>

<style scoped>
.media {
  position: relative;
  height: 100%;
  display: grid;
  grid-template-rows: minmax(0, 1fr) auto;
  background: #0b1220;
  color: white;
  color-scheme: dark;
}
video {
  width: 100%;
  height: 100%;
  object-fit: contain;
  min-height: 0;
}
.tools,
.failure {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 4px;
}
.failure {
  position: absolute;
  inset: 0;
  background: #0b1220;
  flex-direction: column;
}
button,
select {
  min-width: 44px;
  min-height: 40px;
  padding: 0 12px;
  border: 0;
  border-radius: 10px;
  color: white;
  background: #202c40;
  font: inherit;
  font-size: 14px;
  cursor: pointer;
  font-variant-numeric: tabular-nums;
}
button:hover,
select:hover {
  background: #354760;
}
:focus-visible {
  outline: 2px solid #67e8f9;
  outline-offset: 1px;
}
</style>
