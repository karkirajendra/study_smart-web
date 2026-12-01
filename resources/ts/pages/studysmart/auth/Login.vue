<script setup lang="ts">
import { ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'

const showPassword = ref(false)
const form = useForm({ email: '', password: '', remember: false })
const submit = () => form.post(route('studysmart.login.store'), { onFinish: () => form.reset('password') })
</script>

<template>
  <div>
    <h1 class="auth-title">Student sign in</h1>
    <p class="auth-subtitle">Welcome back. Sign in to see today's plan.</p>

    <v-alert v-if="form.errors.email" type="error" variant="tonal" density="compact" class="auth-alert">{{ form.errors.email }}</v-alert>

    <v-form @submit.prevent="submit">
      <v-text-field
        v-model="form.email"
        label="Email"
        type="email"
        autocomplete="username"
        autofocus
        variant="outlined"
        density="comfortable"
        prepend-inner-icon="ri-mail-line"
        class="mb-4"
      />
      <v-text-field
        v-model="form.password"
        label="Password"
        :type="showPassword ? 'text' : 'password'"
        autocomplete="current-password"
        variant="outlined"
        density="comfortable"
        prepend-inner-icon="ri-lock-2-line"
        :append-inner-icon="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'"
        class="mb-2"
        @click:append-inner="showPassword = !showPassword"
      />
      <div class="auth-row-end">
        <Link :href="route('studysmart.password.request')" class="auth-link">Forgot password?</Link>
      </div>
      <v-checkbox v-model="form.remember" label="Keep me signed in on this device" density="compact" hide-details class="mb-4" />
      <v-btn type="submit" block size="large" class="auth-submit" :loading="form.processing" append-icon="ri-arrow-right-line">Sign in</v-btn>
    </v-form>

    <div class="auth-foot">
      New to StudySmart? <Link :href="route('studysmart.register')" class="auth-link">Create an account</Link>
    </div>
  </div>
</template>
