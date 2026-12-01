<script setup lang="ts">
import { ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'

const props = defineProps<{
  mfa: {
    enabled: boolean
    recovery_codes_left: number
    setup: { secret: string; otpauth_uri: string; qr_svg?: string } | null
    recovery_codes: string[] | null
  }
}>()

const password = useForm({ current_password: '', password: '', password_confirmation: '' })
const changePassword = () => password.post(route('studysmart.security.password'), {
  onSuccess: () => password.reset(),
})

const confirmCode = useForm({ code: '' })
const beginSetup = () => router.post(route('studysmart.security.mfa.begin'), {}, { preserveScroll: true })
const confirmSetup = () => confirmCode.post(route('studysmart.security.mfa.confirm'), {
  preserveScroll: true,
  onSuccess: () => confirmCode.reset(),
})

const regenPassword = useForm({ password: '' })
const regenerate = () => regenPassword.post(route('studysmart.security.mfa.codes'), { preserveScroll: true, onSuccess: () => regenPassword.reset() })

const disablePassword = useForm({ password: '' })
const disable = () => disablePassword.delete(route('studysmart.security.mfa.disable'), { preserveScroll: true })

const copied = ref(false)
const copy = async (text: string) => {
  await navigator.clipboard.writeText(text)
  copied.value = true
}
</script>

<template>
  <div>
    <div class="d-flex flex-wrap align-center mb-4 ga-2">
      <h1 class="text-h5">Password and two-factor authentication</h1>
      <v-spacer />
      <v-btn variant="tonal" :href="route('studysmart.security.sessions')" prepend-icon="ri-computer-line">Devices and data</v-btn>
    </div>

    <v-card rounded="lg" variant="outlined" class="pa-4 mb-6">
      <v-card-title class="px-0">Change password</v-card-title>
      <v-form @submit.prevent="changePassword">
        <v-text-field v-model="password.current_password" label="Current password" type="password" autocomplete="current-password" :error-messages="password.errors.current_password" />
        <v-text-field v-model="password.password" label="New password" type="password" autocomplete="new-password" :error-messages="password.errors.password" hint="At least 10 characters, with letters and numbers." persistent-hint />
        <v-text-field v-model="password.password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" />
        <v-btn type="submit" color="primary" :loading="password.processing">Change password</v-btn>
      </v-form>
    </v-card>

    <v-card rounded="lg" variant="outlined" class="pa-4">
      <v-card-title class="px-0">Two-factor authentication</v-card-title>

      <template v-if="mfa.recovery_codes">
        <v-alert type="warning" variant="tonal" class="mb-4">
          Save these recovery codes somewhere safe. Each works once, and they will not be shown again.
        </v-alert>
        <v-sheet rounded="lg" class="pa-4 mb-4 font-mono" color="surface-variant">
          <div v-for="code in mfa.recovery_codes" :key="code">{{ code }}</div>
        </v-sheet>
      </template>

      <template v-if="!mfa.enabled && !mfa.setup">
        <p class="text-body-2 mb-4">Add a second step to sign-in using an authenticator app such as Google Authenticator or Authy.</p>
        <v-btn color="primary" @click="beginSetup">Set up two-factor authentication</v-btn>
      </template>

      <template v-if="!mfa.enabled && mfa.setup">
        <p class="text-body-2 mb-2">Scan this code with your authenticator app, or enter the setup key below.</p>
        <div v-if="mfa.setup.qr_svg" class="mb-3 qr" style="width: 200px; background: #fff; padding: 8px; border-radius: 12px" v-html="mfa.setup.qr_svg" />
        <v-sheet rounded="lg" class="pa-3 mb-2 font-mono text-body-1" color="surface-variant">{{ mfa.setup.secret }}</v-sheet>
        <div class="d-flex ga-2 mb-4">
          <v-btn size="small" variant="tonal" prepend-icon="ri-file-copy-line" @click="copy(mfa.setup.secret)">{{ copied ? 'Copied' : 'Copy key' }}</v-btn>
          <v-btn size="small" variant="text" :href="mfa.setup.otpauth_uri">Open in app</v-btn>
        </div>
        <v-form @submit.prevent="confirmSetup">
          <v-text-field v-model="confirmCode.code" label="6-digit code from the app" inputmode="numeric" :error-messages="confirmCode.errors.code" />
          <v-btn type="submit" color="primary" :loading="confirmCode.processing">Turn on two-factor</v-btn>
        </v-form>
      </template>

      <template v-if="mfa.enabled">
        <v-alert type="success" variant="tonal" class="mb-4">Two-factor authentication is on. Recovery codes left: {{ mfa.recovery_codes_left }}.</v-alert>
        <v-form class="mb-6" @submit.prevent="regenerate">
          <v-text-field v-model="regenPassword.password" label="Password (to create new recovery codes)" type="password" :error-messages="regenPassword.errors.password" />
          <v-btn type="submit" variant="tonal" :loading="regenPassword.processing">Create new recovery codes</v-btn>
        </v-form>
        <v-form @submit.prevent="disable">
          <v-text-field v-model="disablePassword.password" label="Password (to turn two-factor off)" type="password" :error-messages="disablePassword.errors.password" />
          <v-btn type="submit" color="error" variant="tonal" :loading="disablePassword.processing">Turn off two-factor</v-btn>
        </v-form>
      </template>
    </v-card>
  </div>
</template>
