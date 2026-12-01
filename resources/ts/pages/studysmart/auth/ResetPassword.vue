<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import PasswordChecklist from '@/components/PasswordChecklist.vue'

const props = defineProps<{ token: string; email: string }>()
const showPassword = ref(false)
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' })

const passwordValid = computed(() => form.password.length >= 10 && /[A-Za-z]/.test(form.password) && /\d/.test(form.password))
const matches = computed(() => form.password_confirmation.length > 0 && form.password_confirmation === form.password)
const submit = () => form.post(route('studysmart.password.update'), { onFinish: () => form.reset('password', 'password_confirmation') })
</script>

<template>
  <div>
    <h1 class="auth-title">Choose a new password</h1>
    <p class="auth-subtitle">Pick a password you have not used on this account before.</p>
    <v-form @submit.prevent="submit">
      <v-text-field :model-value="form.email" label="Email" type="email" readonly variant="outlined" density="comfortable" prepend-inner-icon="ri-mail-line" class="mb-4" />
      <v-text-field v-model="form.password" label="New password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" :error-messages="form.errors.password" variant="outlined" density="comfortable" prepend-inner-icon="ri-lock-2-line" :append-inner-icon="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'" class="mb-2" @click:append-inner="showPassword = !showPassword" />
      <v-text-field v-model="form.password_confirmation" label="Confirm new password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" :error-messages="form.password_confirmation && !matches ? ['The passwords do not match.'] : []" variant="outlined" density="comfortable" prepend-inner-icon="ri-lock-line" class="mb-1" />
      <PasswordChecklist :password="form.password" :confirm="form.password_confirmation" />
      <v-btn type="submit" block size="large" class="auth-submit" :loading="form.processing" :disabled="!passwordValid || !matches">Update password</v-btn>
    </v-form>
  </div>
</template>
