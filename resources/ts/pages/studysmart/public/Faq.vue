<script setup lang="ts">
interface Faq { question: string; answer: string; short_answer: string | null }
interface Category { name: string; faqs: Faq[] }
defineProps<{ categories: Category[]; uncategorised: Faq[] }>()
</script>

<template>
  <v-container class="py-10" style="max-width: 900px">
    <h1 class="text-h4 font-weight-bold mb-2">Frequently asked questions</h1>
    <p class="text-body-1 text-medium-emphasis mb-8">Answers to the questions students ask most often.</p>

    <section v-for="cat in categories" :key="cat.name" class="mb-8">
      <h2 class="text-h6 mb-3">{{ cat.name }}</h2>
      <v-expansion-panels variant="accordion">
        <v-expansion-panel v-for="f in cat.faqs" :key="f.question" :title="f.question">
          <v-expansion-panel-text>
            <div v-html="f.answer" />
          </v-expansion-panel-text>
        </v-expansion-panel>
      </v-expansion-panels>
    </section>

    <section v-if="uncategorised.length">
      <v-expansion-panels variant="accordion">
        <v-expansion-panel v-for="f in uncategorised" :key="f.question" :title="f.question">
          <v-expansion-panel-text><div v-html="f.answer" /></v-expansion-panel-text>
        </v-expansion-panel>
      </v-expansion-panels>
    </section>

    <v-alert v-if="!categories.length && !uncategorised.length" type="info" variant="tonal">No questions have been published yet.</v-alert>
  </v-container>
</template>
