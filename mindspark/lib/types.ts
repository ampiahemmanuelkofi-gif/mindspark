// Course Builder Types and Interfaces

export interface Course {
  id: number;
  title: string;
  description: string;
  thumbnail?: string;
  status: 'draft' | 'published' | 'archived';
  duration_hours: number;
  students_count: number;
  instructor_id: number;
  modules: Module[];
  created_at: string;
  updated_at: string;
}

export interface Module {
  id: number;
  course_id: number;
  title: string;
  description?: string;
  order: number;
  lessons: Lesson[];
  created_at: string;
  updated_at: string;
}

export interface Lesson {
  id: number;
  course_id: number;
  module_id: number;
  title: string;
  slug: string;
  description?: string;
  video_url?: string;
  duration_minutes: number;
  order: number;
  is_free: boolean;
  created_at: string;
  updated_at: string;
}

export interface CourseStats {
  total_modules: number;
  total_lessons: number;
  estimated_duration: number;
  completed_lessons: number;
}

export interface DragItem {
  type: 'module' | 'lesson';
  id: number;
  moduleId?: number; // For lessons
}

export interface ApiResponse<T> {
  success: boolean;
  data?: T;
  message?: string;
  error?: string;
}

export interface SaveStateOptions {
  autoSave?: boolean;
  debounceMs?: number;
}
