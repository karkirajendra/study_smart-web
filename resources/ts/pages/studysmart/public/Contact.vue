<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3'

const page = usePage()
const form = useForm({ name: '', email: '', phone: '', subject: '', message: '' })
const submit = () => form.post(route('contact.store'), { preserveScroll: true, onSuccess: () => form.reset() })
</script>

<template>
  <v-container class="py-10" style="max-width: 720px">
    <h1 class="text-h4 font-weight-bold mb-2">Contact us</h1>
    <p class="text-body-1 text-medium-emphasis mb-6">Send us a message and we will reply by email.</p>
    <v-alert v-if="(page.props.flash as { status?: string })?.status" type="success" variant="tonal" class="mb-4">
      {{ (page.props.flash as { status?: string }).status }}
    </v-alert>
    <v-form @submit.prevent="submit">
      <v-row dense>
        <v-col cols="12" sm="6"><v-text-field v-model="form.name" label="Full name" :error-messages="form.errors.name" /></v-col>
        <v-col cols="12" sm="6"><v-text-field v-model="form.email" label="Email" type="email" :error-messages="form.errors.email" /></v-col>
        <v-col cols="12" sm="6"><v-text-field v-model="form.phone" label="Phone (optional)" :error-messages="form.errors.phone" /></v-col>
        <v-col cols="12" sm="6"><v-text-field v-model="form.subject" label="Subject (optional)" :error-messages="form.errors.subject" /></v-col>
        <v-col cols="12"><v-textarea v-model="form.message" label="Message" rows="5" auto-grow :error-messages="form.errors.message" /></v-col>
      </v-row>
      <v-btn type="submit" color="primary" size="large" :loading="form.processing" :disabled="!form.name || !form.email || !form.message">Send message</v-btn>
    </v-form>
  </v-container>
</template>
