<template>
  <div class="install-step">
    <SectionHeader :title="t('Step 4 - Database settings')" />

    <p
      v-if="'update' === installerData.installType"
      v-text="
        t(
          'The upgrade process will apply database migrations to your LiveLMS installation. Create and verify a full backup before proceeding.',
        )
      "
      class="RequirementContent mb-4"
    />
    <p
      v-else
      v-text="
        t(
          'LiveLMS uses PostgreSQL exclusively. Enter the connection details for the database that will store this installation. Do not use the PostgreSQL superuser as the application account.',
        )
      "
      class="RequirementContent mb-4"
    />

    <BaseInputText
      id="dbHostForm"
      v-model="installerData.stepData.dbHostForm"
      :help-text="t('ex. localhost or /var/run/postgresql')"
      :label="t('PostgreSQL host or socket directory')"
      maxlength="255"
      name="dbHostForm"
    />

    <BaseInputText
      id="dbPortForm"
      v-model="installerData.stepData.dbPortForm"
      :help-text="t('Default PostgreSQL port: 5432')"
      :label="t('Port')"
      maxlength="25"
      name="dbPortForm"
      type="number"
    />

    <BaseInputText
      id="dbUsernameForm"
      v-model="installerData.stepData.dbUsernameForm"
      :help-text="t('A dedicated PostgreSQL role for LiveLMS')"
      :label="t('Database user')"
      maxlength="63"
      name="dbUsernameForm"
    />

    <div class="field">
      <FloatLabel variant="on">
        <Password
          v-model="installerData.stepData.dbPassForm"
          :feedback="false"
          :input-props="{ maxlength: 255, name: 'dbPassForm' }"
          input-id="dbPassForm"
          toggle-mask
        />
        <label v-text="t('Database Password')" for="dbPassForm" />
      </FloatLabel>
    </div>

    <BaseInputText
      id="dbNameForm"
      v-model="installerData.stepData.dbNameForm"
      :help-text="
        'update' !== installerData.installType
          ? t('The database must already exist, or the PostgreSQL role must have permission to create it.')
          : ''
      "
      :label="t('Database name')"
      maxlength="63"
      name="dbNameForm"
    />

    <div v-if="'update' !== installerData.installType" class="formgroup-inline">
      <div class="field">
        <BaseButton
          :label="t('Check database connection')"
          icon="refresh"
          is-submit
          name="step3"
          type="primary-alternative"
          value="step3"
        />
      </div>
    </div>

    <Message
      v-if="installerData.stepData.dbExists && 'update' !== installerData.installType"
      :closable="false"
      severity="warn"
      class="mb-2"
    >
      {{ t('A database with the same name already exists. If it contains tables, they will be deleted; if it is empty, it will be reused.') }}
    </Message>

    <Message
      v-if="installerData.stepData.connParams"
      id="db_status"
      :closable="false"
      severity="success"
    >
      <table>
        <tbody>
          <tr>
            <td v-text="t('Database host')" />
            <td v-text="installerData.stepData.connParams.host" />
          </tr>
          <tr>
            <td v-text="t('Database port')" />
            <td v-text="installerData.stepData.connParams.port" />
          </tr>
          <tr>
            <td v-text="t('Database driver')" />
            <td>PostgreSQL</td>
          </tr>
        </tbody>
      </table>
    </Message>
    <Message
      v-else-if="installerData.stepData.dbConnError"
      id="db_status"
      :closable="false"
      severity="error"
    >
      {{ t('The PostgreSQL connection failed. Check the host, port, database name, user and password.') }}
      <code v-text="installerData.stepData.dbConnError" />
    </Message>

    <hr />

    <div class="formgroup-inline">
      <div class="field">
        <BaseButton
          :label="t('Previous')"
          icon="back"
          is-submit
          name="step2"
          type="tertiary-alternative"
        />
      </div>
      <BaseButton
        :disabled="!installerData.stepData.connParams"
        :label="t('Next')"
        icon="next"
        is-submit
        name="step4"
        type="success"
      />
      <input id="is_executable" name="is_executable" type="hidden" value="-" />
    </div>
  </div>
</template>

<script setup>
import { inject } from "vue"
import { useI18n } from "vue-i18n"

import FloatLabel from "primevue/floatlabel"
import Password from "primevue/password"
import Message from "primevue/message"
import SectionHeader from "../layout/SectionHeader.vue"
import BaseButton from "../basecomponents/BaseButton.vue"
import BaseInputText from "../basecomponents/BaseInputText.vue"

const { t } = useI18n()
const installerData = inject("installerData")

if (null !== installerData.value.stepData.dbPortForm && undefined !== installerData.value.stepData.dbPortForm) {
  installerData.value.stepData.dbPortForm = String(installerData.value.stepData.dbPortForm)
}

if (installerData.value.installType !== "update") {
  const rawName = installerData.value.stepData?.dbNameForm || ""
  installerData.value.stepData.dbNameForm = rawName.replace(/[^a-zA-Z0-9_]/g, "")
}
</script>
