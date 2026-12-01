<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

const props = defineProps<{
  profile: { name: string; email: string; timezone: string }
  study: {
    semester: number | null
    weekly_target_hours: number
    goals: string | null
    preferred_resource_type: string | null
    resource_types: string[]
    reminders_enabled: boolean
    reminder_time: string
  }
}>()

const form = useForm({
  name: props.profile.name,
  timezone: props.profile.timezone,
  semester: props.study.semester,
  weekly_target_hours: props.study.weekly_target_hours,
  goals: props.study.goals ?? '',
  preferred_resource_type: props.study.preferred_resource_type,
  reminders_enabled: props.study.reminders_enabled,
  reminder_time: props.study.reminder_time,
})
const zones = (typeof Intl.supportedValuesOf === 'function' ? Intl.supportedValuesOf('timeZone') : [props.profile.timezone])
const submit = () => form.put(route('studysmart.profile.update'), { preserveScroll: true })
</script>

<template>
  <div>
    <h1 class="text-h5 mb-4">Profile and study goals</h1>
    <v-row>
      <v-col cols="12" md="6">
        <v-card rounded="lg" variant="outlined" class="pa-4">
          <v-card-title class="px-0">About you</v-card-title>
          <v-form @submit.prevent="submit">
            <v-text-field :model-value="profile.email" label="Email" readonly />
            <v-text-field v-model="form.name" label="Name" :error-messages="form.errors.name" />
            <v-autocomplete v-model="form.timezone" :items="zones" label="Time zone" hint="Plans and deadlines use this to decide what 'today' means." persistent-hint :error-messages="form.errors.timezone" />
            <v-select v-model="form.semester" :items="[1, 2, 3, 4, 5, 6, 7, 8]" label="Semester" clearable :error-messages="form.errors.semester" />
            <v-text-field v-model.number="form.weekly_target_hours" type="number" min="1" max="80" step="0.5" label="Study target per week (hours)" :error-messages="form.errors.weekly_target_hours" />
            <v-select v-model="form.preferred_resource_type" :items="study.resource_types" label="Preferred resource type" clearable :error-messages="form.errors.preferred_resource_type" />
            <v-textarea v-model="form.goals" label="Goals (what you want from this term)" rows="3" auto-grow :error-messages="form.errors.goals" />
            <v-divider class="my-4" />
            <div class="text-subtitle-2 mb-1">Reminders</div>
            <v-switch v-model="form.reminders_enabled" label="Send me my daily plan, deadline and review reminders" color="primary" hide-details class="mb-2" />
            <v-text-field v-model="form.reminder_time" type="time" label="Daily reminder time (your time zone)" :disabled="!form.reminders_enabled" :error-messages="form.errors.reminder_time" />
            <v-btn type="submit" color="primary" :loading="form.processing">Save</v-btn>
          </v-form>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>
