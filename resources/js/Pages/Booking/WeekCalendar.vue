<template>
  <div class="min-h-screen bg-gray-50 py-8 px-4 sm:px-6">
    <div class="max-w-7xl mx-auto">
      <!-- Заголовок -->
      <div v-if="service" class="mb-8 text-center">
        <h1 class="text-2xl font-bold text-gray-900">
          Бронирование: {{ service.name }}
        </h1>
        <p class="text-gray-600 mt-1">
          Площадка: {{ service.location.name }} • Длительность: {{ service.time }} мин
        </p>
        <button
          @click="$inertia.visit('/')"
          class="mt-3 text-blue-600 hover:text-blue-800 font-medium"
        >
          ← Вернуться к списку услуг
        </button>
      </div>

      <!-- Календарь -->
      <div v-if="service" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-5">
        <div
          v-for="date in weekDates"
          :key="date"
          class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden"
        >
          <div class="bg-gray-50 px-4 py-3 text-center">
            <div class="text-sm font-medium text-gray-500">
              {{ formatDate(date).weekday }}
            </div>
            <div class="text-xl font-bold text-gray-900 mt-1">
              {{ formatDate(date).day }}
            </div>
          </div>
          <div class="p-3 space-y-2 max-h-96 overflow-y-auto">
            <button
              v-for="slot in timeSlots"
              :key="slot"
              :disabled="isSlotBusy(date, slot) || isOutsideHours(slot)"
              @click="selectSlot(date, slot)"
              class="w-full text-left px-3 py-2 text-sm rounded-lg transition-colors"
              :class="{
                'bg-red-100 text-red-800 cursor-not-allowed': isSlotBusy(date, slot),
                'bg-green-100 text-green-800 hover:bg-green-200': !isSlotBusy(date, slot) && !isOutsideHours(slot),
                'opacity-40': isOutsideHours(slot)
              }"
            >
              {{ slot }}
            </button>
          </div>
        </div>
      </div>

      <!-- Модалка -->
      <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-md">
          <div class="p-6">
            <h2 class="text-xl font-bold text-gray-900 mb-4">
              Забронировать на {{ selectedDateReadable }} в {{ selectedTime }}
            </h2>
            <form @submit.prevent="submitBooking">
              <div class="mb-4">
                <input v-model="form.username" type="text" placeholder="Имя" required class="w-full px-3 py-2 border rounded-lg" />
              </div>
              <div class="mb-6">
                <input v-model="form.phone" type="tel" placeholder="Телефон" required class="w-full px-3 py-2 border rounded-lg" />
              </div>
              <div class="flex justify-end gap-3">
                <button type="button" @click="showModal = false" class="px-4 py-2 text-gray-700">Отмена</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Забронировать</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  service: Object,
  weekData: Object
})

// Защита: не запускать логику, пока service не загружен
if (!props.service) {
  // Vue не будет рендерить слоты, пока service не появится
}

const showModal = ref(false)
const selectedDate = ref('')
const selectedTime = ref('')
const form = ref({ username: '', phone: '' })

const weekDates = computed(() => {
  const today = new Date()
  const start = new Date(today)
  start.setDate(today.getDate() - today.getDay() + 1)
  if (today.getDay() === 0) start.setDate(start.getDate() - 7)
  return Array.from({ length: 6 }, (_, i) => {
    const d = new Date(start)
    d.setDate(start.getDate() + i)
    return d.toISOString().split('T')[0]
  })
})

const timeSlots = computed(() => {
  const slots = []
  for (let h = 10; h < 20; h++) {
    slots.push(`${String(h).padStart(2, '0')}:00`)
    slots.push(`${String(h).padStart(2, '0')}:30`)
  }
  return slots
})

const formatDate = (dateStr) => {
  const d = new Date(dateStr)
  return {
    weekday: d.toLocaleDateString('ru-RU', { weekday: 'short' }),
    day: d.getDate()
  }
}

const selectedDateReadable = computed(() => {
  if (!selectedDate.value) return ''
  return new Date(selectedDate.value).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long' })
})

const isOutsideHours = (time) => {
  const [h, m] = time.split(':').map(Number)
  const total = h * 60 + m
  return total + (props.service?.time || 0) + 30 > 20 * 60
}

const isSlotBusy = (date, time) => {
  if (!props.service) return false
  const bookings = props.weekData[date] || []
  const start = new Date(`${date}T${time}:00`)
  const end = new Date(start)
  end.setMinutes(end.getMinutes() + props.service.time + 30)
  return bookings.some(b => {
    const bStart = new Date(b.date_start)
    const bEnd = new Date(b.date_finish)
    return start < bEnd && end > bStart
  })
}

const selectSlot = (date, time) => {
  if (isSlotBusy(date, time) || isOutsideHours(time)) return
  selectedDate.value = date
  selectedTime.value = time
  showModal.value = true
}

const submitBooking = () => {
  router.post('/booking', {
    service_id: props.service.id,
    date: selectedDate.value,
    time: selectedTime.value,
    username: form.value.username,
    phone: form.value.phone
  })
}
</script>