<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

const useRecovery = ref(false)
const form = useForm({ code: '', recovery_code: '' })
const submit = () => form.post(route('studysmart.two-factor.store'), {
  onFinish: () => form.reset(),
})
</script>

<template>
  <div>
    <h1 class="text-h5 mb-2">Two-factor check</h1>
    <p class="text-body-2 text-medium-emphasis mb-4">
      {{ useRecovery ? 'Enter one of your recovery codes. Each code works once.' : 'Enter the 6-digit code from your authenticator app.' }}
    </p>
    <v-form @submit.prevent="submit">
      <v-text-field
        v-if="!useRecovery"
        v-model="form.code"
        label="Authentication code"
        inputmode="numeric"
        autocomplete="one-time-code"
        maxlength="10"
        :error-messages="form.errors.code"
        autofocus
      />
      <v-text-field
        v-else
        v-model="form.recovery_code"
        label="Recovery code"
        autocomplete="off"
        :error-messages="form.errors.code"
        autofocus
      />
      <v-btn type="submit" block color="primary" size="large" :loading="form.processing">Verify</v-btn>
    </v-form>
    <v-btn variant="text" block class="mt-3" @click="useRecovery = !useRecovery">
      {{ useRecovery ? 'Use my authenticator app instead' : 'Use a recovery code instead' }}
    </v-btn>
  </div>
</template>
