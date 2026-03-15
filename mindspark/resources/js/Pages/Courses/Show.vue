<script setup>
import { ref, onMounted, computed } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
    course: Object,
    lessons: Array,
    enrollment: Object,
    isEnrolled: Boolean,
})

const lessons = ref(props.lessons || [])
const enrollment = ref(props.enrollment)
const isEnrolled = ref(props.isEnrolled || false)
const selectedLesson = ref(null)
const loading = ref(false)

const enrollForm = useForm({
    course_id: props.course.id,
    price_paid: props.course.price,
    payment_method: 'stripe',
    transaction_id: null,
})

const totalDuration = computed(() => {
    return lessons.value.reduce((total, lesson) => total + lesson.duration_minutes, 0)
})

const progressPercentage = computed(() => {
    if (!enrollment.value) return 0
    return enrollment.value.progress_percentage || 0
})

const enroll = async () => {
    loading.value = true
    try {
        const response = await fetch('/api/enrollments', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('api_token')}`,
            },
            body: JSON.stringify(enrollForm.data()),
        })

        if (response.ok) {
            const data = await response.json()
            enrollment.value = data
            isEnrolled.value = true
            alert('Successfully enrolled!')
        } else {
            alert('Enrollment failed. Please try again.')
        }
    } catch (error) {
        console.error('Enrollment error:', error)
        alert('An error occurred. Please try again.')
    } finally {
        loading.value = false
    }
}

const selectLesson = (lesson) => {
    selectedLesson.value = lesson
}
</script>

<template>
    <AppLayout :title="course.title">
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ course.title }}
                </h2>
                <div v-if="!isEnrolled" class="flex items-center space-x-4">
                    <span class="text-2xl font-bold text-blue-600">AED {{ course.price }}</span>
                    <button @click="enroll"
                            :disabled="loading"
                            class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-medium py-2 px-6 rounded-lg transition-colors duration-200">
                        {{ loading ? 'Enrolling...' : 'Enroll Now' }}
                    </button>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Main Content -->
                    <div class="lg:col-span-2">
                        <!-- Course Video Preview -->
                        <div class="bg-white overflow-hidden shadow-lg rounded-lg mb-8">
                            <div class="aspect-video">
                                <iframe v-if="course.video_preview_url"
                                        :src="course.video_preview_url"
                                        class="w-full h-full"
                                        frameborder="0"
                                        allowfullscreen>
                                </iframe>
                                <div v-else class="w-full h-full bg-gray-200 flex items-center justify-center">
                                    <svg class="w-16 h-16 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M2 6a2 2 0 012-2h6a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V6zM14.553 7.106A1 1 0 0014 8v4a1 1 0 00.553.894l2 1A1 1 0 0018 13V7a1 1 0 00-1.447-.894l-2 1z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Course Description -->
                        <div class="bg-white overflow-hidden shadow-lg rounded-lg mb-8">
                            <div class="p-6">
                                <h3 class="text-2xl font-bold text-gray-900 mb-4">About This Course</h3>
                                <p class="text-gray-700 mb-6">{{ course.long_description }}</p>

                                <!-- Course Stats -->
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                                    <div class="text-center">
                                        <div class="text-2xl font-bold text-blue-600">{{ lessons.length }}</div>
                                        <div class="text-sm text-gray-600">Lessons</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-2xl font-bold text-blue-600">{{ Math.floor(totalDuration / 60) }}h {{ totalDuration % 60 }}m</div>
                                        <div class="text-sm text-gray-600">Duration</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-2xl font-bold text-blue-600">{{ course.students_count }}</div>
                                        <div class="text-sm text-gray-600">Students</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-2xl font-bold text-blue-600">{{ course.rating }}</div>
                                        <div class="text-sm text-gray-600">Rating</div>
                                    </div>
                                </div>

                                <!-- Learning Outcomes -->
                                <div v-if="course.learning_outcomes" class="mb-6">
                                    <h4 class="text-lg font-semibold text-gray-900 mb-3">What You'll Learn</h4>
                                    <ul class="space-y-2">
                                        <li v-for="outcome in JSON.parse(course.learning_outcomes)" :key="outcome"
                                            class="flex items-start">
                                            <svg class="w-5 h-5 text-green-500 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                            </svg>
                                            <span class="text-gray-700">{{ outcome }}</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Course Curriculum -->
                        <div class="bg-white overflow-hidden shadow-lg rounded-lg">
                            <div class="p-6">
                                <h3 class="text-2xl font-bold text-gray-900 mb-6">Course Curriculum</h3>
                                <div class="space-y-4">
                                    <div v-for="lesson in lessons" :key="lesson.id"
                                         @click="selectLesson(lesson)"
                                         class="flex items-center justify-between p-4 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors duration-200">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center text-sm font-medium mr-4">
                                                {{ lesson.order }}
                                            </div>
                                            <div>
                                                <h4 class="font-medium text-gray-900">{{ lesson.title }}</h4>
                                                <p class="text-sm text-gray-600">{{ lesson.description }}</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center text-sm text-gray-500">
                                            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                            </svg>
                                            {{ lesson.duration_minutes }}m
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="lg:col-span-1">
                        <!-- Enrollment Status -->
                        <div v-if="isEnrolled" class="bg-white overflow-hidden shadow-lg rounded-lg mb-6">
                            <div class="p-6">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Your Progress</h4>
                                <div class="mb-4">
                                    <div class="flex justify-between text-sm text-gray-600 mb-2">
                                        <span>Overall Progress</span>
                                        <span>{{ progressPercentage }}%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-blue-600 h-2 rounded-full transition-all duration-300"
                                             :style="{ width: progressPercentage + '%' }"></div>
                                    </div>
                                </div>
                                <Link href="/dashboard/my-courses"
                                      class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors duration-200 text-center block">
                                    Continue Learning
                                </Link>
                            </div>
                        </div>

                        <!-- Course Info -->
                        <div class="bg-white overflow-hidden shadow-lg rounded-lg mb-6">
                            <div class="p-6">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Course Details</h4>
                                <div class="space-y-3">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Level:</span>
                                        <span class="font-medium capitalize">{{ course.level }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Category:</span>
                                        <span class="font-medium capitalize">{{ course.category }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Duration:</span>
                                        <span class="font-medium">{{ Math.floor(totalDuration / 60) }}h {{ totalDuration % 60 }}m</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Lessons:</span>
                                        <span class="font-medium">{{ lessons.length }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Students:</span>
                                        <span class="font-medium">{{ course.students_count }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Instructor Info -->
                        <div class="bg-white overflow-hidden shadow-lg rounded-lg">
                            <div class="p-6">
                                <h4 class="text-lg font-semibold text-gray-900 mb-4">Instructor</h4>
                                <div class="flex items-center mb-4">
                                    <div class="w-12 h-12 bg-gray-300 rounded-full flex items-center justify-center text-lg font-medium text-gray-700 mr-4">
                                        {{ course.instructor?.name?.charAt(0) || 'M' }}
                                    </div>
                                    <div>
                                        <h5 class="font-medium text-gray-900">{{ course.instructor?.name || 'Mindspark Instructor' }}</h5>
                                        <p class="text-sm text-gray-600">Professional Designer</p>
                                    </div>
                                </div>
                                <p class="text-gray-700 text-sm">
                                    Expert instructor with 10+ years of experience in graphic design and digital marketing across the UAE.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>