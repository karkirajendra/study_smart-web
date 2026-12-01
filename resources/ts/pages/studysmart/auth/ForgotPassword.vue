<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'

const form = useForm({ email: '' })
const submit = () => form.post(route('studysmart.password.email'))
</script>

<template>
  <div>
    <h1 class="auth-title">Reset your password</h1>
    <p class="auth-subtitle">Enter your email and we will send you a link to choose a new password.</p>
    <v-form @submit.prevent="submit">
      <v-text-field v-model="form.email" label="Email" type="email" autocomplete="email" :error-messages="form.errors.email" variant="outlined" density="comfortable" prepend-inner-icon="ri-mail-line" class="mb-4" />
      <v-btn type="submit" block size="large" class="auth-submit" :loading="form.processing" append-icon="ri-send-plane-line">Send reset link</v-btn>
    </v-form>
    <div class="auth-foot"><Link :href="route('studysmart.login')" class="auth-link">Back to sign in</Link></div>
  </div>
</template>
