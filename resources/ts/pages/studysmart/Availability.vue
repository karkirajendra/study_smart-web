<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import AppDatePicker from '@/components/AppDatePicker.vue'

interface Weekly { id?: number; weekday: number; start_minute: number; end_minute: number }
interface Dated { id?: number; specific_date: string; start_minute: number; end_minute: number }
const props = defineProps<{ weekly: Weekly[]; dated: Dated[] }>()

const clock = (m: number) => `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`
const toMinutes = (t: string) => { const [h, m] = t.split(':').map(Number); return h * 60 + m }
const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']

const form = useForm({
  weekly: props.weekly.map(w => ({ weekday: w.weekday, start: clock(w.start_minute), end: clock(w.end_minute) })),
  dated: props.dated.map(d => ({ specific_date: d.specific_date, start: clock(d.start_minute), end: clock(d.end_minute) })),
})

const addWeekly = () => form.weekly.push({ weekday: 1, start: '09:00', end: '11:00' })
const addDated = () => form.dated.push({ specific_date: '', start: '09:00', end: '11:00' })

const submit = () => {
  form.transform(data => ({
    weekly: data.weekly.map(w => ({ weekday: w.weekday, start_minute: toMinutes(w.start), end_minute: toMinutes(w.end) })),
    dated: data.dated.map(d => ({ specific_date: d.specific_date, start_minute: toMinutes(d.start), end_minute: toMinutes(d.end) })),
  })).put(route('studysmart.availability.save'), { preserveScroll: true })
}
</script>

<template>
  <div>
    <h1 class="text-h5 mb-1">Availability</h1>
    <p class="text-body-2 text-medium-emphasis mb-4">Windows must not overlap. A date override replaces the weekly pattern for that day.</p>

    <v-form @submit.prevent="submit">
      <v-card rounded="lg" variant="outlined" class="pa-4 mb-4">
        <div class="d-flex align-center mb-2">
          <h2 class="text-subtitle-1">Weekly pattern</h2>
          <v-spacer />
          <v-btn size="small" variant="tonal" prepend-icon="ri-add-line" @click="addWeekly">Add window</v-btn>
        </div>
        <v-row v-for="(w, i) in form.weekly" :key="'w' + i" dense align="center">
          <v-col cols="12" sm="4"><v-select v-model="w.weekday" :items="days.map((d, n) => ({ title: d, value: n }))" label="Day" /></v-col>
          <v-col cols="5" sm="3"><v-text-field v-model="w.start" type="time" label="From" /></v-col>
          <v-col cols="5" sm="3"><v-text-field v-model="w.end" type="time" label="To" /></v-col>
          <v-col cols="2" sm="2"><v-btn icon="ri-delete-bin-line" variant="text" color="error" @click="form.weekly.splice(i, 1)" /></v-col>
        </v-row>
        <div v-if="form.weekly.length === 0" class="text-body-2 text-medium-emphasis">No weekly windows yet.</div>
      </v-card>

      <v-card rounded="lg" variant="outlined" class="pa-4 mb-4">
        <div class="d-flex align-center mb-2">
          <h2 class="text-subtitle-1">Date overrides</h2>
          <v-spacer />
          <v-btn size="small" variant="tonal" prepend-icon="ri-add-line" @click="addDated">Add date</v-btn>
        </div>
        <v-row v-for="(d, i) in form.dated" :key="'d' + i" dense align="center">
          <v-col cols="12" sm="4"><AppDatePicker v-model="d.specific_date" label="Date" /></v-col>
          <v-col cols="5" sm="3"><v-text-field v-model="d.start" type="time" label="From" /></v-col>
          <v-col cols="5" sm="3"><v-text-field v-model="d.end" type="time" label="To" /></v-col>
          <v-col cols="2" sm="2"><v-btn icon="ri-delete-bin-line" variant="text" color="error" @click="form.dated.splice(i, 1)" /></v-col>
        </v-row>
      </v-card>

      <v-btn type="submit" color="primary" size="large" :loading="form.processing">Save availability</v-btn>
    </v-form>
  </div>
</template>
