<template>
  <div>
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-3xl font-bold text-gray-800">Documents</h1>
      <button
        @click="showModal = true"
        class="px-4 py-2 bg-primary-600 text-white rounded-md hover:bg-primary-700"
        v-if="authStore.isAdmin || authStore.isFleetManager"
      >
        Upload Document
      </button>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
          <select v-model="filters.category" @change="fetchDocuments" class="w-full border border-gray-300 rounded-md px-3 py-2">
            <option value="">All Categories</option>
            <option value="insurance">Insurance</option>
            <option value="registration">Registration</option>
            <option value="inspection">Inspection</option>
            <option value="license">License</option>
            <option value="permit">Permit</option>
            <option value="tax">Tax</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
          <select v-model="filters.status" @change="fetchDocuments" class="w-full border border-gray-300 rounded-md px-3 py-2">
            <option value="">All</option>
            <option value="expiring_soon">Expiring Soon</option>
            <option value="expired">Expired</option>
            <option value="active">Active</option>
          </select>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700 mb-2">Vehicle</label>
          <select v-model="filters.vehicle_id" @change="fetchDocuments" class="w-full border border-gray-300 rounded-md px-3 py-2">
            <option value="">All Vehicles</option>
            <option v-for="vehicle in vehicles" :key="vehicle.id" :value="vehicle.id">
              {{ vehicle.registration_number }}
            </option>
          </select>
        </div>
        <div class="flex items-end">
          <button
            @click="clearFilters"
            class="w-full px-4 py-2 border border-gray-300 rounded-md hover:bg-gray-50"
          >
            Clear Filters
          </button>
        </div>
      </div>
    </div>

    <LoadingSpinner v-if="loading" />
    <ErrorMessage v-if="error" :message="error" />

    <!-- Document List -->
    <div v-else class="bg-white rounded-lg shadow overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vehicle/User</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Expiry Date</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="document in documents" :key="document.id">
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
              {{ document.title }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ document.category }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ document.vehicle?.registration_number || document.user?.name || 'N/A' }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
              {{ document.expiry_date ? formatDate(document.expiry_date) : 'N/A' }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span
                v-if="document.is_expired"
                class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800"
              >
                Expired
              </span>
              <span
                v-else-if="document.is_expiring_soon"
                class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800"
              >
                Expiring Soon
              </span>
              <span
                v-else
                class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800"
              >
                Active
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
              <a
                :href="document.file_url"
                target="_blank"
                class="text-primary-600 hover:text-primary-900 mr-4"
              >
                View
              </a>
              <a
                :href="`/api/documents/${document.id}/download`"
                class="text-green-600 hover:text-green-900"
              >
                Download
              </a>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Upload Document Modal -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50"
      @click.self="showModal = false"
    >
      <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Upload Document</h3>
        <form @submit.prevent="handleUpload">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Category</label>
              <select v-model="form.category" required class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2">
                <option value="insurance">Insurance</option>
                <option value="registration">Registration</option>
                <option value="inspection">Inspection</option>
                <option value="license">License</option>
                <option value="permit">Permit</option>
                <option value="tax">Tax</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Title</label>
              <input
                v-model="form.title"
                type="text"
                required
                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Vehicle</label>
              <select v-model="form.vehicle_id" class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2">
                <option value="">Select Vehicle (Optional)</option>
                <option v-for="vehicle in vehicles" :key="vehicle.id" :value="vehicle.id">
                  {{ vehicle.registration_number }}
                </option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Expiry Date (Optional)</label>
              <input
                v-model="form.expiry_date"
                type="date"
                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">File</label>
              <input
                type="file"
                @change="handleFileChange"
                required
                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                class="mt-1 block w-full"
              />
              <p class="mt-1 text-sm text-gray-500">Max file size: 10MB. Accepted formats: PDF, JPG, PNG, DOC, DOCX</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Description (Optional)</label>
              <textarea
                v-model="form.description"
                rows="3"
                class="mt-1 block w-full border border-gray-300 rounded-md px-3 py-2"
              ></textarea>
            </div>
            <div class="flex justify-end space-x-3">
              <button
                type="button"
                @click="showModal = false"
                class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="uploading"
                class="px-4 py-2 bg-primary-600 text-white rounded-md hover:bg-primary-700 disabled:opacity-50"
              >
                <span v-if="uploading">Uploading...</span>
                <span v-else>Upload</span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useAuthStore } from '../stores/auth'
import api from '../services/api'
import LoadingSpinner from '../components/LoadingSpinner.vue'
import ErrorMessage from '../components/ErrorMessage.vue'
import SuccessMessage from '../components/SuccessMessage.vue'

const authStore = useAuthStore()
const documents = ref([])
const vehicles = ref([])
const loading = ref(true)
const error = ref('')
const success = ref('')
const showModal = ref(false)
const uploading = ref(false)
const filters = ref({
  category: '',
  status: '',
  vehicle_id: '',
})
const form = ref({
  category: 'insurance',
  title: '',
  vehicle_id: '',
  user_id: '',
  expiry_date: '',
  description: '',
  file: null,
})

onMounted(() => {
  fetchDocuments()
  fetchVehicles()
})

async function fetchDocuments() {
  try {
    loading.value = true
    error.value = ''
    const params = new URLSearchParams()
    
    if (filters.value.category) params.append('category', filters.value.category)
    if (filters.value.status === 'expiring_soon') params.append('expiring_soon', '30')
    if (filters.value.status === 'expired') params.append('expired', '1')
    if (filters.value.vehicle_id) params.append('vehicle_id', filters.value.vehicle_id)

    const response = await api.get(`/documents?${params.toString()}`)
    documents.value = response.data.data || []
  } catch (err) {
    console.error('Error fetching documents:', err)
    error.value = err.response?.data?.message || 'Failed to load documents'
  } finally {
    loading.value = false
  }
}

async function fetchVehicles() {
  try {
    const response = await api.get('/vehicles')
    vehicles.value = response.data.data || response.data || []
  } catch (err) {
    console.error('Error fetching vehicles:', err)
  }
}

function handleFileChange(event) {
  form.value.file = event.target.files[0]
}

async function handleUpload() {
  try {
    uploading.value = true
    error.value = ''
    success.value = ''

    const formData = new FormData()
    formData.append('category', form.value.category)
    formData.append('title', form.value.title)
    if (form.value.vehicle_id) formData.append('vehicle_id', form.value.vehicle_id)
    if (form.value.expiry_date) formData.append('expiry_date', form.value.expiry_date)
    if (form.value.description) formData.append('description', form.value.description)
    formData.append('file', form.value.file)

    await api.post('/documents', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    })

    success.value = 'Document uploaded successfully'
    showModal.value = false
    form.value = {
      category: 'insurance',
      title: '',
      vehicle_id: '',
      user_id: '',
      expiry_date: '',
      description: '',
      file: null,
    }
    await fetchDocuments()
  } catch (err) {
    console.error('Error uploading document:', err)
    error.value = err.response?.data?.message || 'Failed to upload document'
  } finally {
    uploading.value = false
  }
}

function clearFilters() {
  filters.value = {
    category: '',
    status: '',
    vehicle_id: '',
  }
  fetchDocuments()
}

function formatDate(date) {
  return new Date(date).toLocaleDateString()
}
</script>

