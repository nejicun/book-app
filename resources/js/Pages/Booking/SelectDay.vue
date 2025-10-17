<template>
  <div class="p-6 max-w-4xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">
      Выберите день для: {{ service.name }} ({{ service.time }} мин)
    </h1>

    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3">
      <button
        v-for="day in weekDays"
        :key="day.date"
        :class="[
          'p-4 rounded-lg text-center border',
          day.isSunday ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white hover:bg-blue-50 border-blue-200',
          selectedDate === day.date ? 'border-blue-500 bg-blue-100' : ''
        ]"
        :disabled="day.isSunday"
        @click="selectDay(day.date)"
      >
        <div class="font-medium">{{ day.dayName }}</div>
        <div class="text-lg">{{ day.day }}</div>
        <div class="text-sm text-gray-500">{{ day.month }}</div>
      </button>
    </div>

    <div class="mt-6">
      <button @click="$inertia.visit('/')" class="text-blue-600 hover:underline">
        ← Назад к услугам
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  service: Object
})

const selectedDate = ref(null)
const weekDays = ref([])

onMounted(() => {
  const today = new Date()
  const startOfWeek = new Date(today)
  // Понедельник текущей недели
  startOfWeek.setDate(today.getDate() - today.getDay() + 1)
  if (today.getDay() === 0) {
    startOfWeek.setDate(startOfWeek.getDate() - 7)
  }

  const days = []
  const formatter = new Intl.DateTimeFormat('ru-RU', {
    weekday: 'short',
    day: 'numeric',
    month: 'short'
  })

  for (let i = 0; i < 6; i++) { // пн–сб
    const date = new Date(startOfWeek)
    date.setDate(startOfWeek.getDate() + i)
    const parts = formatter.formatToParts(date)
    const dayName = parts.find(p => p.type === 'weekday')?.value || ''
    const day = parts.find(p => p.type === 'day')?.value || ''
    const month = parts.find(p => p.type === 'month')?.value || ''

    days.push({
      date: date.toISOString().split('T')[0], // YYYY-MM-DD
      dayName: dayName.charAt(0).toUpperCase() + dayName.slice(1),
      day,
      month,
      isSunday: false
    })
  }

  weekDays.value = days
})

const selectDay = (date) => {
  selectedDate.value = date
  router.visit(`/booking/${props.service.id}/slots?date=${date}`)
}
</script>