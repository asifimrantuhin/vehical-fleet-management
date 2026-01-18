<template>
  <div>
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Trip Details</h1>
    <div v-if="trip" class="bg-white rounded-lg shadow p-6">
      <h2 class="text-2xl font-bold mb-4">{{ trip.trip_number }}</h2>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <p class="text-sm text-gray-600">Origin</p>
          <p class="text-lg font-medium">{{ trip.origin_address }}</p>
        </div>
        <div>
          <p class="text-sm text-gray-600">Destination</p>
          <p class="text-lg font-medium">{{ trip.destination_address }}</p>
        </div>
        <div>
          <p class="text-sm text-gray-600">Distance</p>
          <p class="text-lg font-medium">{{ trip.distance_km }} km</p>
        </div>
        <div>
          <p class="text-sm text-gray-600">Status</p>
          <p class="text-lg font-medium">{{ trip.status }}</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '../services/api'

const route = useRoute()
const trip = ref(null)

onMounted(() => {
  fetchTrip()
})

async function fetchTrip() {
  try {
    const response = await api.get(`/trips/${route.params.id}`)
    trip.value = response.data
  } catch (error) {
    console.error('Error fetching trip:', error)
  }
}
</script>

