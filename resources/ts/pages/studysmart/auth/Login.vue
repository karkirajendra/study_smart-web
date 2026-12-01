<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'

const form = useForm({ email: '', password: '', remember: false })
const submit = () => form.post(route('studysmart.login.store'), { onFinish: () => form.reset('password') })
</script>

<template>
  <div>
    <h1 class="text-h5 mb-4">Sign in</h1>
    <v-form @submit.prevent="submit">
      <v-text-field v-model="form.email" label="Email" type="email" autocomplete="username" :error-messages="form.errors.email" />
      <v-text-field v-model="form.password" label="Password" type="password" autocomplete="current-password" :error-messages="form.errors.password" />
      <v-checkbox v-model="form.remember" label="Keep me signed in" density="compact" hide-details class="mb-2" />
      <v-btn type="submit" block color="primary" size="large" :loading="form.processing">Sign in</v-btn>
    </v-form>
    <div class="d-flex justify-space-between text-body-2 mt-4">
      <Link :href="route('studysmart.password.request')">Forgot password?</Link>
      <Link :href="route('studysmart.register')">Create an account</Link>
    </div>
  </div>
</template>
