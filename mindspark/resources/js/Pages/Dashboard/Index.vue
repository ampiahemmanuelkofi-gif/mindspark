<script setup>
import { ref, onMounted, computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
    enrollments: Array,
    certificates: Array,
    stats: Object,
})

const enrollments = ref(props.enrollments?.data || [])
const certificates = ref(props.certificates || [])
const stats = ref(props.stats || {
    totalCourses: 0,
    completedCourses: 0,
    totalHours: 0,
    certificatesEarned: 0,
})

const loading = ref(false)

const recentEnrollments = computed(() => {
    return enrollments.value.slice(0, 3)
})

const recentCertificates = computed(() => {
    return certificates.value.slice(0, 3)
})

const getProgressColor = (percentage) => {
    if (percentage >= 80) return 'bg-green-500'
    if (percentage >= 50) return 'bg-yellow-500'
    return 'bg-red-500'
}

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    })
}

onMounted(async () => {
    // Load dashboard data if needed
    await loadDashboardData()
})

const loadDashboardData = async () => {
    loading.value = true
    try {
        // This would be handled by Inertia props in a real implementation
        // For now, we'll use the props passed from the controller
    } catch (error) {
        console.error('Error loading dashboard data:', error)
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <AppLayout title="My Dashboard">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                My Learning Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Stats Overview -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white overflow-hidden shadow-lg rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <svg class="w-8 h-8 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <div class="text-2xl font-bold text-gray-900">{{ stats.totalCourses }}</div>
                                    <div class="text-sm text-gray-600">Enrolled Courses</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-lg rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <svg class="w-8 h-8 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <div class="text-2xl font-bold text-gray-900">{{ stats.completedCourses }}</div>
                                    <div class="text-sm text-gray-600">Completed Courses</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-lg rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <svg class="w-8 h-8 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <div class="text-2xl font-bold text-gray-900">{{ stats.totalHours }}</div>
                                    <div class="text-sm text-gray-600">Hours Watched</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-lg rounded-lg">
                        <div class="p-6">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <svg class="w-8 h-8 text-yellow-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div class="ml-4">
                                    <div class="text-2xl font-bold text-gray-900">{{ stats.certificatesEarned }}</div>
                                    <div class="text-sm text-gray-600">Certificates</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- My Courses -->
                    <div class="bg-white overflow-hidden shadow-lg rounded-lg">
                        <div class="p-6">
                            <div class="flex justify-between items-center mb-6">
                                <h3 class="text-xl font-bold text-gray-900">My Courses</h3>
                                <Link href="/dashboard/my-courses"
                                      class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                    View All →
                                </Link>
                            </div>

                            <div v-if="recentEnrollments.length === 0" class="text-center py-8">
                                <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <h4 class="text-lg font-medium text-gray-900 mb-2">No courses yet</h4>
                                <p class="text-gray-600 mb-4">Start your learning journey today!</p>
                                <Link href="/courses"
                                      class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors duration-200">
                                    Browse Courses
                                </Link>
                            </div>

                            <div v-else class="space-y-4">
                                <div v-for="enrollment in recentEnrollments" :key="enrollment.id"
                                     class="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
                                    <div class="flex items-center">
                                        <img :src="enrollment.course.image_url || 'https://images.unsplash.com/photo-1611162617305-c69b3fa7fbe0?w=60&h=60&fit=crop'"
                                             :alt="enrollment.course.title"
                                             class="w-12 h-12 rounded-lg object-cover mr-4">
                                        <div>
                                            <h4 class="font-medium text-gray-900">{{ enrollment.course.title }}</h4>
                                            <p class="text-sm text-gray-600">Progress: {{ enrollment.progress_percentage }}%</p>
                                        </div>
                                    </div>
                                    <div class="flex flex-col items-end">
                                        <div class="w-20 bg-gray-200 rounded-full h-2 mb-2">
                                            <div :class="getProgressColor(enrollment.progress_percentage)"
                                                 class="h-2 rounded-full transition-all duration-300"
                                                 :style="{ width: enrollment.progress_percentage + '%' }"></div>
                                        </div>
                                        <Link :href="`/courses/${enrollment.course.slug}/learn`"
                                              class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                            Continue →
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Certificates -->
                    <div class="bg-white overflow-hidden shadow-lg rounded-lg">
                        <div class="p-6">
                            <div class="flex justify-between items-center mb-6">
                                <h3 class="text-xl font-bold text-gray-900">My Certificates</h3>
                                <Link href="/dashboard/certificates"
                                      class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                    View All →
                                </Link>
                            </div>

                            <div v-if="recentCertificates.length === 0" class="text-center py-8">
                                <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <h4 class="text-lg font-medium text-gray-900 mb-2">No certificates yet</h4>
                                <p class="text-gray-600">Complete courses to earn certificates!</p>
                            </div>

                            <div v-else class="space-y-4">
                                <div v-for="certificate in recentCertificates" :key="certificate.id"
                                     class="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
                                    <div class="flex items-center">
                                        <div class="w-12 h-12 bg-yellow-100 text-yellow-600 rounded-lg flex items-center justify-center mr-4">
                                            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <h4 class="font-medium text-gray-900">{{ certificate.course.title }}</h4>
                                            <p class="text-sm text-gray-600">Earned {{ formatDate(certificate.issued_at) }}</p>
                                        </div>
                                    </div>
                                    <Link :href="`/certificates/${certificate.id}`"
                                          class="bg-yellow-600 hover:bg-yellow-700 text-white text-sm font-medium py-2 px-3 rounded transition-colors duration-200">
                                        View
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white overflow-hidden shadow-lg rounded-lg mt-8">
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-gray-900 mb-6">Quick Actions</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <Link href="/courses"
                                  class="flex items-center justify-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition-colors duration-200">
                                <div class="text-center">
                                    <svg class="w-8 h-8 text-blue-600 mx-auto mb-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M10.394 2.08a1 1 0 00-.788 0l-7 3a1 1 0 000 1.84L5.25 8.051a.999.999 0 01.356-.257l4-1.714a1 1 0 11.788 1.84L7.667 9.088l1.94.831a1 1 0 00.787 0l7-3a1 1 0 000-1.84l-7-3zM3.31 9.397L5 10.12v4.102a8.969 8.969 0 00-1.05-.174 1 1 0 01-.89-.89 11.115 11.115 0 01.25-3.762zM9.3 16.573A9.026 9.026 0 007 14.935v-3.957l1.818.78a3 3 0 002.364 0l5.508-2.361a11.026 11.026 0 01.25 3.762 1 1 0 01-.89.89 8.968 8.968 0 00-5.35 2.524 1 1 0 01-1.4 0zM6 18a1 1 0 001-1v-2.065a8.935 8.935 0 00-2-.712V17a1 1 0 001 1z"/>
                                    </svg>
                                    <div class="font-medium text-gray-900">Browse Courses</div>
                                    <div class="text-sm text-gray-600">Find your next course</div>
                                </div>
                            </Link>

                            <Link href="/dashboard/my-courses"
                                  class="flex items-center justify-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-green-500 hover:bg-green-50 transition-colors duration-200">
                                <div class="text-center">
                                    <svg class="w-8 h-8 text-green-600 mx-auto mb-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <div class="font-medium text-gray-900">Continue Learning</div>
                                    <div class="text-sm text-gray-600">Resume your courses</div>
                                </div>
                            </Link>

                            <Link href="/dashboard/certificates"
                                  class="flex items-center justify-center p-4 border-2 border-dashed border-gray-300 rounded-lg hover:border-yellow-500 hover:bg-yellow-50 transition-colors duration-200">
                                <div class="text-center">
                                    <svg class="w-8 h-8 text-yellow-600 mx-auto mb-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <div class="font-medium text-gray-900">My Certificates</div>
                                    <div class="text-sm text-gray-600">View achievements</div>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>