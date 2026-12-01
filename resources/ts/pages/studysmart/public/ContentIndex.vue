<script setup lang="ts">
interface Card { id: number; title: string; slug: string | null; summary: string | null; image_url: string | null; file_url: string | null; url: string | null; date: string | null }
const props = defineProps<{ title: string; path: string; detail: boolean; items: Card[] }>()

const href = (c: Card) => (props.detail && c.slug ? route('content.show', { path: props.path, slug: c.slug }) : (c.file_url ?? c.url ?? undefined))
</script>

<template>
  <v-container class="py-10" style="max-width: 1100px">
    <h1 class="text-h4 font-weight-bold mb-6">{{ title }}</h1>

    <v-alert v-if="items.length === 0" variant="tonal" type="info">Nothing has been published here yet.</v-alert>

    <v-row v-else>
      <v-col v-for="c in items" :key="c.id" cols="12" sm="6" md="4">
        <v-card rounded="lg" variant="outlined" height="100%" class="d-flex flex-column">
          <v-img v-if="c.image_url" :src="c.image_url" height="180" cover :alt="c.title" />
          <v-card-item>
            <v-card-title class="text-wrap">{{ c.title }}</v-card-title>
            <v-card-subtitle v-if="c.date">{{ c.date }}</v-card-subtitle>
          </v-card-item>
          <v-card-text v-if="c.summary" class="text-body-2">{{ c.summary }}</v-card-text>
          <v-spacer />
          <v-card-actions v-if="href(c)">
            <v-btn variant="text" color="primary" :href="href(c)" :target="c.file_url ? '_blank' : undefined">
              {{ c.file_url ? 'Download' : detail ? 'Read more' : 'Open' }}
            </v-btn>
          </v-card-actions>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>
