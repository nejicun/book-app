<template>
  <div class="min-h-screen bg-gray-50 py-12 px-4 sm:px-6">
    <div class="max-w-4xl mx-auto">
      <h1 class="text-3xl font-bold text-gray-900 text-center mb-10">
        Выберите услугу для бронирования
      </h1>

      <div v-if="services.length === 0" class="text-center text-gray-500">
        Загрузка...
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div
          v-for="service in services"
          :key="service.id"
          class="bg-white rounded-lg shadow p-6 hover:shadow-md transition cursor-pointer"
          @click="goToBooking(service.id)"
        >
          <div class="flex justify-between items-start">
            <div>
              <h2 class="text-xl font-semibold text-gray-800">
                {{ service.name }}
              </h2>
              <p class="text-gray-600 mt-1">
                Длительность: {{ service.time }} мин
              </p>
            </div>
            <span class="bg-blue-100 text-blue-800 text-sm font-medium px-2.5 py-0.5 rounded">
              {{ service.location.name }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { router } from '@inertiajs/vue3'

defineProps({
  services: Array
})

const goToBooking = (serviceId) => {
  router.visit(`/booking/${serviceId}`)
}
</script>