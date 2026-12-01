<script setup lang="ts">
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

const useRecovery = ref(false)
const form = useForm({ code: '', recovery_code: '' })
const submit = () => form.post(route('studysmart.two-factor.store'), { onFinish: () => form.reset() })
</script>

<template>
  <div>
    <h1 class="auth-title">Two-step check</h1>
    <p class="auth-subtitle">
      {{ useRecovery ? 'Enter one of your recovery codes. Each code works once.' : 'Enter the 6-digit code from your authenticator app.' }}
    </p>
    <v-form @submit.prevent="submit">
      <v-text-field v-if="!useRecovery" v-model="form.code" label="Authentication code" inputmode="numeric" autocomplete="one-time-code" maxlength="10" :error-messages="form.errors.code" autofocus variant="outlined" density="comfortable" prepend-inner-icon="ri-shield-keyhole-line" class="mb-4" />
      <v-text-field v-else v-model="form.recovery_code" label="Recovery code" autocomplete="off" :error-messages="form.errors.code" autofocus variant="outlined" density="comfortable" prepend-inner-icon="ri-key-2-line" class="mb-4" />
      <v-btn type="submit" block size="large" class="auth-submit" :loading="form.processing" append-icon="ri-arrow-right-line">Verify</v-btn>
    </v-form>
    <div class="auth-foot">
      <a class="auth-link" @click="useRecovery = !useRecovery">{{ useRecovery ? 'Use my authenticator app instead' : 'Use a recovery code instead' }}</a>
    </div>
  </div>
</template>
