// API Client for Course Builder with React Query Integration

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Course, Module, Lesson, ApiResponse } from '@/lib/types';

const API_BASE_URL = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000/api';

// API Client Methods
const courseApi = {
  // Courses
  async getCourse(courseId: number): Promise<Course> {
    const response = await fetch(`${API_BASE_URL}/courses/${courseId}`);
    if (!response.ok) throw new Error('Failed to fetch course');
    const data = await response.json();
    return data.data;
  },

  // Modules
  async getModules(courseId: number): Promise<Module[]> {
    const response = await fetch(`${API_BASE_URL}/courses/${courseId}/modules`);
    if (!response.ok) throw new Error('Failed to fetch modules');
    const data = await response.json();
    return data.data;
  },

  async createModule(
    courseId: number,
    moduleData: Partial<Module>
  ): Promise<Module> {
    const response = await fetch(`${API_BASE_URL}/courses/${courseId}/modules`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(moduleData),
    });
    if (!response.ok) throw new Error('Failed to create module');
    const data = await response.json();
    return data.data;
  },

  async updateModule(moduleId: number, moduleData: Partial<Module>): Promise<Module> {
    const response = await fetch(`${API_BASE_URL}/modules/${moduleId}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(moduleData),
    });
    if (!response.ok) throw new Error('Failed to update module');
    const data = await response.json();
    return data.data;
  },

  async deleteModule(moduleId: number): Promise<void> {
    const response = await fetch(`${API_BASE_URL}/modules/${moduleId}`, {
      method: 'DELETE',
    });
    if (!response.ok) throw new Error('Failed to delete module');
  },

  async reorderModules(
    courseId: number,
    order: Record<number, number>
  ): Promise<void> {
    const response = await fetch(`${API_BASE_URL}/courses/${courseId}/modules/reorder`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ order }),
    });
    if (!response.ok) throw new Error('Failed to reorder modules');
  },

  // Lessons
  async getLessons(moduleId: number): Promise<Lesson[]> {
    const response = await fetch(`${API_BASE_URL}/modules/${moduleId}/lessons`);
    if (!response.ok) throw new Error('Failed to fetch lessons');
    const data = await response.json();
    return data.data;
  },

  async getLesson(lessonId: number): Promise<Lesson> {
    const response = await fetch(`${API_BASE_URL}/lessons/${lessonId}`);
    if (!response.ok) throw new Error('Failed to fetch lesson');
    const data = await response.json();
    return data.data;
  },

  async createLesson(moduleId: number, lessonData: Partial<Lesson>): Promise<Lesson> {
    const response = await fetch(`${API_BASE_URL}/modules/${moduleId}/lessons`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(lessonData),
    });
    if (!response.ok) throw new Error('Failed to create lesson');
    const data = await response.json();
    return data.data;
  },

  async updateLesson(lessonId: number, lessonData: Partial<Lesson>): Promise<Lesson> {
    const response = await fetch(`${API_BASE_URL}/lessons/${lessonId}`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(lessonData),
    });
    if (!response.ok) throw new Error('Failed to update lesson');
    const data = await response.json();
    return data.data;
  },

  async deleteLesson(lessonId: number): Promise<void> {
    const response = await fetch(`${API_BASE_URL}/lessons/${lessonId}`, {
      method: 'DELETE',
    });
    if (!response.ok) throw new Error('Failed to delete lesson');
  },

  async reorderLessons(
    moduleId: number,
    order: Record<number, number>
  ): Promise<void> {
    const response = await fetch(`${API_BASE_URL}/modules/${moduleId}/lessons/reorder`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ order }),
    });
    if (!response.ok) throw new Error('Failed to reorder lessons');
  },

  async publishCourse(courseId: number): Promise<Course> {
    const response = await fetch(`${API_BASE_URL}/courses/${courseId}/publish`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
    });
    if (!response.ok) throw new Error('Failed to publish course');
    const data = await response.json();
    return data.data;
  },
};

// React Query Hooks

export function useCourse(courseId: number) {
  return useQuery({
    queryKey: ['course', courseId],
    queryFn: () => courseApi.getCourse(courseId),
    staleTime: 1000 * 60 * 5, // 5 minutes
  });
}

export function useModules(courseId: number) {
  return useQuery({
    queryKey: ['modules', courseId],
    queryFn: () => courseApi.getModules(courseId),
    staleTime: 1000 * 60 * 5,
  });
}

export function useLesson(lessonId: number) {
  return useQuery({
    queryKey: ['lesson', lessonId],
    queryFn: () => courseApi.getLesson(lessonId),
    staleTime: 1000 * 60 * 5,
  });
}

export function useCreateModule(courseId: number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (moduleData: Partial<Module>) => courseApi.createModule(courseId, moduleData),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['modules', courseId] });
    },
  });
}

export function useUpdateModule() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ moduleId, moduleData }: { moduleId: number; moduleData: Partial<Module> }) =>
      courseApi.updateModule(moduleId, moduleData),
    onSuccess: (data) => {
      queryClient.invalidateQueries({ queryKey: ['modules'] });
      queryClient.setQueryData(['module', data.id], data);
    },
  });
}

export function useDeleteModule() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (moduleId: number) => courseApi.deleteModule(moduleId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['modules'] });
    },
  });
}

export function useReorderModules(courseId: number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (order: Record<number, number>) => courseApi.reorderModules(courseId, order),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['modules', courseId] });
    },
  });
}

export function useCreateLesson() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ moduleId, lessonData }: { moduleId: number; lessonData: Partial<Lesson> }) =>
      courseApi.createLesson(moduleId, lessonData),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['lessons'] });
    },
  });
}

export function useUpdateLesson() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ lessonId, lessonData }: { lessonId: number; lessonData: Partial<Lesson> }) =>
      courseApi.updateLesson(lessonId, lessonData),
    onSuccess: (data) => {
      queryClient.invalidateQueries({ queryKey: ['lessons'] });
      queryClient.setQueryData(['lesson', data.id], data);
    },
  });
}

export function useDeleteLesson() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (lessonId: number) => courseApi.deleteLesson(lessonId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['lessons'] });
    },
  });
}

export function useReorderLessons() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ moduleId, order }: { moduleId: number; order: Record<number, number> }) =>
      courseApi.reorderLessons(moduleId, order),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['lessons'] });
    },
  });
}

export function usePublishCourse() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (courseId: number) => courseApi.publishCourse(courseId),
    onSuccess: (data) => {
      queryClient.setQueryData(['course', data.id], data);
    },
  });
}
