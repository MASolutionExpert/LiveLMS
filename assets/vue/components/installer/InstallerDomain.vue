<template>
  <section
    class="mb-6 rounded-lg border p-4"
    aria-labelledby="https-title"
  >
    <h3
      id="https-title"
      class="install-subtitle mb-2"
    >
      {{ t("Domain and secure connection") }}
    </h3>
    <p
      v-if="setup.ready"
      role="status"
    >
      {{ t("HTTPS is active") }} · <bdi>{{ setup.ready }}</bdi>
    </p>
    <template v-else>
      <p>
        {{ t("Point the approved domain’s DNS A record directly to this server before continuing.") }}
        <bdi>{{ setup.ip }}</bdi>
      </p>
      <label
        for="site-domain"
        class="mt-3 block"
        >{{ t("Site domain") }}</label
      >
      <input
        id="site-domain"
        v-model.trim="domain"
        dir="ltr"
        type="text"
        inputmode="url"
        autocomplete="off"
        autocapitalize="off"
        spellcheck="false"
        maxlength="253"
        class="my-2 w-full rounded border p-3"
        placeholder="learn.example.org"
        :disabled="busy"
        @keydown.enter.prevent="activate"
        @input="status = ''"
      />
      <button
        type="button"
        class="rounded bg-primary px-4 py-2 text-white disabled:opacity-60"
        :disabled="busy || !domain"
        @click="activate"
      >
        {{ t("Check DNS and enable HTTPS") }}
      </button>
      <p
        role="status"
        aria-live="polite"
        class="mt-2"
      >
        {{ status ? t(messages[status] || messages.unavailable) : "" }}
      </p>
      <p class="mt-2 text-sm">
        {{ t("After verification, installation restarts on the secure address. Do not enter passwords over HTTP.") }}
      </p>
    </template>
  </section>
</template>
<script setup>
import { ref } from "vue"
import { useI18n } from "vue-i18n"
const props = defineProps({ setup: { type: Object, required: true }, locale: { type: String, default: "en_US" } })
const { t } = useI18n()
const domain = ref("")
const status = ref("")
const busy = ref(false)
const messages = {
  checking: "Checking DNS, certificate and reverse proxy…",
  invalid: "Enter a domain only, without a scheme, port or path.",
  unapproved: "This domain needs approval from the server owner.",
  dns: "Check the A record. Remove conflicting records, IPv6 and CDN proxying for this setup.",
  busy: "Please wait 30 seconds before trying again.",
  pending: "Certificate or proxy verification is pending. Check ports 80 and 443 and try again shortly.",
  forbidden: "Refresh this page to start a new session.",
  unavailable: "Could not verify the connection. Check the server configuration.",
  ready: "HTTPS is active",
}
async function activate() {
  if (busy.value || !domain.value) return
  busy.value = true
  status.value = "checking"
  try {
    const response = await fetch("/main/install/index.php?activateDomain=1", {
      method: "POST",
      headers: { "X-Domain-Token": props.setup.token },
      body: new URLSearchParams({ domain: domain.value }),
      redirect: "error",
    })
    const result = await response.json()
    status.value = result.status
    if (
      result.status === "ready" &&
      result.domain === domain.value.toLowerCase() &&
      /^[a-z0-9.-]+$/.test(result.domain)
    ) {
      window.location.assign(
        "https://" + result.domain + "/main/install/index.php?language_list=" + encodeURIComponent(props.locale),
      )
    }
  } catch {
    status.value = "unavailable"
  } finally {
    busy.value = false
  }
}
</script>
