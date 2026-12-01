<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3'

interface Item { id: number; title: string; slug: string; summary: string | null; body: string; image_url: string | null; date: string | null; data: Record<string, unknown> }
interface Image { id: number; title: string; image_url: string | null }
const props = defineProps<{ title: string; path: string; type: string; item: Item; images?: Image[] }>()
const page = usePage()
const flash = () => (page.props.flash as { status?: string } | undefined)?.status

const isVacancy = props.type === 'vacancy'
const form = useForm<{ name: string; email: string; phone: string; message: string; resume: File | null }>({
  name: '', email: '', phone: '', message: '', resume: null,
})
const submit = () => form.post(route('vacancies.apply', { slug: props.item.slug }), { forceFormData: true, preserveScroll: true, onSuccess: () => form.reset() })
</script>

<template>
  <v-container class="py-10" style="max-width: 900px">
    <v-btn variant="text" class="mb-4 px-0" prepend-icon="ri-arrow-left-line" :href="route('content.index', { path })">Back to {{ title }}</v-btn>
    <v-img v-if="item.image_url" :src="item.image_url" max-height="360" cover rounded="lg" class="mb-6" :alt="item.title" />
    <h1 class="text-h4 font-weight-bold mb-2">{{ item.title }}</h1>
    <div v-if="item.date" class="text-body-2 text-medium-emphasis mb-4">{{ item.date }}</div>
    <p v-if="item.summary" class="text-h6 font-weight-regular mb-6">{{ item.summary }}</p>
    <div class="cms-body" v-html="item.body" />

    <v-row v-if="images?.length" class="mt-6">
      <v-col v-for="img in images" :key="img.id" cols="6" md="4">
        <v-img v-if="img.image_url" :src="img.image_url" aspect-ratio="4/3" cover rounded="lg" :alt="img.title || item.title" />
        <div v-if="img.title" class="text-body-2 text-medium-emphasis mt-1">{{ img.title }}</div>
      </v-col>
    </v-row>

    <template v-if="isVacancy">
      <v-divider class="my-10" />
      <h2 class="text-h5 mb-2">Apply for this role</h2>
      <v-alert v-if="flash()" type="success" variant="tonal" class="mb-4">{{ flash() }}</v-alert>
      <v-form @submit.prevent="submit">
        <v-row dense>
          <v-col cols="12" sm="6"><v-text-field v-model="form.name" label="Full name" :error-messages="form.errors.name" /></v-col>
          <v-col cols="12" sm="6"><v-text-field v-model="form.email" label="Email" type="email" :error-messages="form.errors.email" /></v-col>
          <v-col cols="12" sm="6"><v-text-field v-model="form.phone" label="Phone (optional)" :error-messages="form.errors.phone" /></v-col>
          <v-col cols="12" sm="6">
            <v-file-input v-model="form.resume" label="Résumé (PDF or Word)" accept=".pdf,.doc,.docx" :error-messages="form.errors.resume" prepend-icon="" prepend-inner-icon="ri-attachment-2" />
          </v-col>
          <v-col cols="12"><v-textarea v-model="form.message" label="Cover note (optional)" rows="4" auto-grow :error-messages="form.errors.message" /></v-col>
        </v-row>
        <v-btn type="submit" color="primary" size="large" :loading="form.processing" :disabled="!form.name || !form.email || !form.resume">Send application</v-btn>
      </v-form>
    </template>
  </v-container>
</template>
