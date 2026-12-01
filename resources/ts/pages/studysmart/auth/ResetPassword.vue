<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

const props = defineProps<{ token: string; email: string }>()
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' })
const submit = () => form.post(route('studysmart.password.update'), {
  onFinish: () => form.reset('password', 'password_confirmation'),
})
</script>

<template>
  <div>
    <h1 class="text-h5 mb-4">Choose a new password</h1>
    <v-form @submit.prevent="submit">
      <v-text-field v-model="form.email" label="Email" type="email" readonly />
      <v-text-field v-model="form.password" label="New password" type="password" autocomplete="new-password" :error-messages="form.errors.password" hint="At least 10 characters, with letters and numbers." persistent-hint />
      <v-text-field v-model="form.password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" class="mt-2" />
      <v-btn type="submit" block color="primary" size="large" :loading="form.processing">Update password</v-btn>
    </v-form>
  </div>
</template>
