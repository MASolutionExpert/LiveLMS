<template>
  <section
    v-if="token || items.length || error"
    class="rounded-xl border border-gray-25 bg-white p-4"
  >
    <h2 class="text-lg font-semibold">{{ t("Online classes") }}</h2>
    <p
      v-if="error"
      role="alert"
      class="my-2"
    >
      {{ t("Unable to load or save the class. Please try again.") }}
    </p>
    <ul class="divide-y divide-gray-25">
      <li
        v-for="item in items"
        :key="item.join"
        class="flex flex-wrap items-center justify-between gap-3 py-3"
      >
        <div class="min-w-0">
          <strong
            class="break-words"
            dir="auto"
            >{{ item.title }}</strong
          >
          <div class="text-sm">
            <bdi>{{ date(item.start) }}</bdi> – <bdi>{{ date(item.end) }}</bdi>
          </div>
        </div>
        <a
          v-if="item.start <= now && now < item.end"
          :href="item.join"
          class="text-primary underline"
          >{{ t("Join") }}</a
        >
        <span v-else>{{ now < item.start ? t("Upcoming") : t("Ended") }}</span>
      </li>
    </ul>
    <details
      v-if="token"
      class="mt-2"
    >
      <summary class="cursor-pointer text-primary">{{ t("Schedule online class") }}</summary>
      <form
        class="mt-3 flex flex-wrap items-end gap-3"
        @submit.prevent="save"
      >
        <label class="flex min-w-0 flex-col gap-1"
          >{{ t("Title") }}
          <input
            v-model.trim="title"
            class="rounded border p-2"
            required
            maxlength="150"
            dir="auto"
          />
        </label>
        <label class="flex min-w-0 flex-col gap-1"
          >{{ t("Start time") }} ({{ zone }})
          <input
            v-model="start"
            type="datetime-local"
            class="rounded border p-2"
            required
          />
        </label>
        <label class="flex flex-col gap-1"
          >{{ t("Duration (minutes)") }}
          <input
            v-model="minutes"
            type="number"
            class="rounded border p-2"
            min="1"
            max="1440"
            required
          />
        </label>
        <button
          class="rounded bg-primary px-4 py-2 text-white"
          :disabled="busy || !title"
        >
          {{ t("Save") }}
        </button>
      </form>
    </details>
  </section>
</template>
<script setup>
import { ref, onMounted, onUnmounted } from "vue"
import { useI18n } from "vue-i18n"
const props = defineProps({ courseId: { type: Number, required: true }, sessionId: { type: Number, required: true } })
const { t, locale } = useI18n()
const zone = Intl.DateTimeFormat().resolvedOptions().timeZone
const date = (value) =>
  new Date(value * 1000).toLocaleString(locale.value.replaceAll("_", "-"), { dateStyle: "medium", timeStyle: "short" })
const items = ref([])
const token = ref(null)
const title = ref("")
const start = ref("")
const minutes = ref(60)
const busy = ref(false)
const error = ref(false)
const now = ref(Date.now() / 1000)
let timer
const controller = new AbortController()
async function load(body) {
  if (busy.value) return
  busy.value = true
  error.value = false
  try {
    const response = await fetch("/conference/plugnmeet/course/" + props.courseId + "/" + props.sessionId, {
      method: body ? "POST" : "GET",
      body,
      headers: { Accept: "application/json" },
      signal: controller.signal,
      cache: "no-store",
    })
    if (!body && [401, 403, 404].includes(response.status)) return
    if (!response.ok) throw new Error()
    const result = await response.json()
    items.value = result.items
    token.value = result.token
    if (body) {
      title.value = ""
      start.value = ""
    }
  } catch (e) {
    if (e.name !== "AbortError") error.value = true
  } finally {
    busy.value = false
  }
}
function save() {
  return load(
    new URLSearchParams({
      _token: token.value,
      title: title.value,
      start: String(Math.floor(new Date(start.value).getTime() / 1000)),
      minutes: String(minutes.value),
    }),
  )
}
onMounted(() => {
  load()
  timer = setInterval(() => {
    now.value = Date.now() / 1000
  }, 10000)
})
onUnmounted(() => {
  clearInterval(timer)
  controller.abort()
})
</script>
