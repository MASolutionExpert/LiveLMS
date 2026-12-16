<template>
  <div class="install-step">
    <SectionHeader :title="t('Step 3 - License')" />

    <p
      v-text="t('LiveLMS is free software distributed under the GNU General Public License, version 3 or later.')"
      class="RequirementHeading mb-4"
    />

    <a
      v-text="t('Printable version')"
      class="mb-4"
      href="../../documentation/license.html"
      target="_blank"
      rel="noopener noreferrer"
    />

    <div class="field">
      <pre
        class="bg-gray-15 py-3 px-6 h-80 overflow-y-auto text-sm border border-solid border-gray-25 rounded-md"
        v-html="installerData.stepData.license"
      />
    </div>

    <BaseCheckbox
      id="accept_licence"
      v-model="acceptLicence"
      :label="t('I accept')"
      name="accept"
    />

    <hr />

    <div class="formgroup-inline">
      <div class="field">
        <BaseButton
          :label="t('Previous')"
          icon="back"
          is-submit
          name="step1"
          type="tertiary-alternative"
        />
      </div>
      <BaseButton
        id="license-next"
        :disabled="!acceptLicence"
        :label="t('Next')"
        icon="next"
        is-submit
        name="step3"
        type="success"
      />
      <input
        id="is_executable"
        name="is_executable"
        type="hidden"
        value="-"
      />
    </div>
  </div>
</template>

<script setup>
import { inject, ref } from "vue"
import { useI18n } from "vue-i18n"
import BaseButton from "../basecomponents/BaseButton.vue"
import BaseCheckbox from "../basecomponents/BaseCheckbox.vue"
import SectionHeader from "../layout/SectionHeader.vue"

const { t } = useI18n()
const installerData = inject("installerData")
const acceptLicence = ref(false)
</script>
