<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'

const form = useForm({ email: '' })
const submit = () => form.post(route('studysmart.password.email'))
</script>

<template>
  <div>
    <h1 class="text-h5 mb-2">Reset your password</h1>
    <p class="text-body-2 text-medium-emphasis mb-4">Enter your email and we will send you a link to choose a new password.</p>
    <v-form @submit.prevent="submit">
      <v-text-field v-model="form.email" label="Email" type="email" autocomplete="email" :error-messages="form.errors.email" />
      <v-btn type="submit" block color="primary" size="large" :loading="form.processing">Send reset link</v-btn>
    </v-form>
    <div class="text-body-2 text-center mt-4"><Link :href="route('studysmart.login')">Back to sign in</Link></div>
  </div>
</template>
