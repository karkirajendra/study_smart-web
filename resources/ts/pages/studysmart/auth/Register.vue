<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import PasswordChecklist from '@/components/PasswordChecklist.vue'

const showPassword = ref(false)
const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
})

const passwordValid = computed(() => form.password.length >= 10 && /[A-Za-z]/.test(form.password) && /\d/.test(form.password))
const matches = computed(() => form.password_confirmation.length > 0 && form.password_confirmation === form.password)
const canSubmit = computed(() => form.name.trim() !== '' && form.email.trim() !== '' && passwordValid.value && matches.value)

const submit = () => form.post(route('studysmart.register.store'), {
  onFinish: () => form.reset('password', 'password_confirmation'),
})
</script>

<template>
  <div>
    <h1 class="auth-title">Create your account</h1>
    <p class="auth-subtitle">Free for students. We will email you a link to confirm your address.</p>

    <v-form @submit.prevent="submit">
      <v-text-field v-model="form.name" label="Full name" autocomplete="name" :error-messages="form.errors.name" variant="outlined" density="comfortable" prepend-inner-icon="ri-user-line" class="mb-4" />
      <v-text-field v-model="form.email" label="Email" type="email" autocomplete="email" :error-messages="form.errors.email" variant="outlined" density="comfortable" prepend-inner-icon="ri-mail-line" class="mb-4" />
      <v-text-field
        v-model="form.password"
        label="Password"
        :type="showPassword ? 'text' : 'password'"
        autocomplete="new-password"
        :error-messages="form.errors.password"
        variant="outlined"
        density="comfortable"
        prepend-inner-icon="ri-lock-2-line"
        :append-inner-icon="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'"
        class="mb-2"
        @click:append-inner="showPassword = !showPassword"
      />
      <v-text-field
        v-model="form.password_confirmation"
        label="Confirm password"
        :type="showPassword ? 'text' : 'password'"
        autocomplete="new-password"
        :error-messages="form.password_confirmation && !matches ? ['The passwords do not match.'] : []"
        variant="outlined"
        density="comfortable"
        prepend-inner-icon="ri-lock-line"
        class="mb-1"
      />
      <PasswordChecklist :password="form.password" :confirm="form.password_confirmation" />
      <v-btn type="submit" block size="large" class="auth-submit" :loading="form.processing" :disabled="!canSubmit" append-icon="ri-arrow-right-line">Create account</v-btn>
    </v-form>

    <div class="auth-foot">
      Already registered? <Link :href="route('studysmart.login')" class="auth-link">Sign in</Link>
    </div>
  </div>
</template>
