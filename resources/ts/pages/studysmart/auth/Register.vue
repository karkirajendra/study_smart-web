<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'

const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
})
const submit = () => form.post(route('studysmart.register.store'), {
  onFinish: () => form.reset('password', 'password_confirmation'),
})
</script>

<template>
  <div>
    <h1 class="text-h5 mb-4">Create your account</h1>
    <v-form @submit.prevent="submit">
      <v-text-field v-model="form.name" label="Full name" autocomplete="name" :error-messages="form.errors.name" />
      <v-text-field v-model="form.email" label="Email" type="email" autocomplete="email" :error-messages="form.errors.email" />
      <v-text-field v-model="form.password" label="Password" type="password" autocomplete="new-password" :error-messages="form.errors.password" hint="At least 10 characters, with letters and numbers." persistent-hint />
      <v-text-field v-model="form.password_confirmation" label="Confirm password" type="password" autocomplete="new-password" class="mt-2" />
      <v-btn type="submit" block color="primary" size="large" :loading="form.processing">Create account</v-btn>
    </v-form>
    <div class="text-body-2 text-center mt-4">
      Already registered? <Link :href="route('studysmart.login')">Sign in</Link>
    </div>
  </div>
</template>
