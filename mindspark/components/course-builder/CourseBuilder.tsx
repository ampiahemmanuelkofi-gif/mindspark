'use client';

import React, { useState, useCallback, useEffect } from 'react';
import { Module, Lesson, CourseStats } from '@/lib/types';
import {
  useCourse,
  useModules,
  useCreateModule,
  useUpdateModule,
  useDeleteModule,
  useReorderModules,
  useCreateLesson,
  useUpdateLesson,
  useDeleteLesson,
  useReorderLessons,
  usePublishCourse,
} from '@/hooks/useCourseBuilder';
import {
  calculateCourseStats,
  updateModuleInList,
  updateLessonInModule,
  debounce,
} from '@/lib/courseBuilderUtils';
import CourseHeader from './CourseHeader';
import ModuleList from './ModuleList';
import LessonEditor from './LessonEditor';
import { useToast } from '@/components/ui/use-toast';
import { Loader2 } from 'lucide-react';

interface CourseBuilderProps {
  courseId: number;
  onBack?: () => void;
}

export default function CourseBuilder({ courseId, onBack }: CourseBuilderProps) {
  const { toast } = useToast();

  // Data fetching
  const { data: course, isLoading: isCourseLoading, error: courseError } = useCourse(courseId);
  const { data: modules = [], isLoading: isModulesLoading, error: modulesError } = useModules(courseId);

  // Local state
  const [localModules, setLocalModules] = useState<Module[]>([]);
  const [selectedLessonId, setSelectedLessonId] = useState<number | undefined>();
  const [unsavedChanges, setUnsavedChanges] = useState(false);
  const [stats, setStats] = useState<CourseStats>({
    total_modules: 0,
    total_lessons: 0,
    estimated_duration: 0,
    completed_lessons: 0,
  });

  // Update local modules when fetched
  useEffect(() => {
    if (modules.length > 0) {
      setLocalModules(modules);
      setStats(calculateCourseStats(modules));
    }
  }, [modules]);

  // Mutations
  const createModuleMutation = useCreateModule(courseId);
  const updateModuleMutation = useUpdateModule();
  const deleteModuleMutation = useDeleteModule();
  const reorderModulesMutation = useReorderModules(courseId);

  const createLessonMutation = useCreateLesson();
  const updateLessonMutation = useUpdateLesson();
  const deleteLessonMutation = useDeleteLesson();
  const reorderLessonsMutation = useReorderLessons();

  const publishCourseMutation = usePublishCourse();

  // Error handling
  useEffect(() => {
    if (courseError) {
      toast({
        title: 'Error',
        description: 'Failed to load course',
        variant: 'destructive',
      });
    }
    if (modulesError) {
      toast({
        title: 'Error',
        description: 'Failed to load modules',
        variant: 'destructive',
      });
    }
  }, [courseError, modulesError, toast]);

  // Module handlers
  const handleAddModule = useCallback(async () => {
    try {
      const newModule = await createModuleMutation.mutateAsync({
        title: 'New Module',
        description: '',
        order: localModules.length,
      });
      setLocalModules([...localModules, { ...newModule, lessons: [] }]);
      setUnsavedChanges(true);
      toast({
        title: 'Success',
        description: 'Module created successfully',
      });
    } catch (error) {
      toast({
        title: 'Error',
        description: 'Failed to create module',
        variant: 'destructive',
      });
    }
  }, [localModules, createModuleMutation, toast]);

  const handleUpdateModule = useCallback(
    (moduleId: number, data: Partial<Module>) => {
      const updatedModules = localModules.map((m) =>
        m.id === moduleId ? { ...m, ...data } : m
      );
      setLocalModules(updatedModules);
      setStats(calculateCourseStats(updatedModules));
      setUnsavedChanges(true);

      updateModuleMutation.mutate({
        moduleId,
        moduleData: data,
      });
    },
    [localModules, updateModuleMutation]
  );

  const handleDeleteModule = useCallback(
    (moduleId: number) => {
      const updatedModules = localModules.filter((m) => m.id !== moduleId);
      setLocalModules(updatedModules);
      setStats(calculateCourseStats(updatedModules));
      setUnsavedChanges(true);

      deleteModuleMutation.mutate(moduleId);
      toast({
        title: 'Success',
        description: 'Module deleted successfully',
      });
    },
    [localModules, deleteModuleMutation, toast]
  );

  const handleReorderModules = useCallback(
    (order: Record<number, number>) => {
      reorderModulesMutation.mutate(order);
      setUnsavedChanges(true);
      toast({
        title: 'Success',
        description: 'Modules reordered',
      });
    },
    [reorderModulesMutation, toast]
  );

  // Lesson handlers
  const handleAddLesson = useCallback(
    (moduleId: number) => {
      try {
        const module = localModules.find((m) => m.id === moduleId);
        if (!module) return;

        const newLesson: Partial<Lesson> = {
          title: 'New Lesson',
          description: '',
          duration_minutes: 0,
          is_free: false,
          order: module.lessons.length,
        };

        createLessonMutation.mutate(
          { moduleId, lessonData: newLesson },
          {
            onSuccess: (createdLesson) => {
              const updatedModules = localModules.map((m) =>
                m.id === moduleId
                  ? {
                      ...m,
                      lessons: [...m.lessons, createdLesson],
                    }
                  : m
              );
              setLocalModules(updatedModules);
              setStats(calculateCourseStats(updatedModules));
              setSelectedLessonId(createdLesson.id);
              setUnsavedChanges(true);
              toast({
                title: 'Success',
                description: 'Lesson created',
              });
            },
          }
        );
      } catch (error) {
        toast({
          title: 'Error',
          description: 'Failed to create lesson',
          variant: 'destructive',
        });
      }
    },
    [localModules, createLessonMutation, toast]
  );

  const handleUpdateLesson = useCallback(
    (lessonId: number, data: Partial<Lesson>) => {
      const updatedModules = localModules.map((m) => ({
        ...m,
        lessons: m.lessons.map((l) => (l.id === lessonId ? { ...l, ...data } : l)),
      }));
      setLocalModules(updatedModules);
      setUnsavedChanges(true);

      updateLessonMutation.mutate({
        lessonId,
        lessonData: data,
      });
    },
    [localModules, updateLessonMutation]
  );

  const handleDeleteLesson = useCallback(
    (lessonId: number) => {
      const updatedModules = localModules.map((m) => ({
        ...m,
        lessons: m.lessons.filter((l) => l.id !== lessonId),
      }));
      setLocalModules(updatedModules);
      setStats(calculateCourseStats(updatedModules));
      setSelectedLessonId(undefined);
      setUnsavedChanges(true);

      deleteLessonMutation.mutate(lessonId);
      toast({
        title: 'Success',
        description: 'Lesson deleted',
      });
    },
    [localModules, deleteLessonMutation, toast]
  );

  const handleReorderLessons = useCallback(
    (moduleId: number, order: Record<number, number>) => {
      reorderLessonsMutation.mutate({ moduleId, order });
      setUnsavedChanges(true);
    },
    [reorderLessonsMutation]
  );

  const handlePublish = useCallback(() => {
    if (stats.total_lessons === 0) {
      toast({
        title: 'Error',
        description: 'Course must have at least one lesson',
        variant: 'destructive',
      });
      return;
    }

    publishCourseMutation.mutate(courseId, {
      onSuccess: () => {
        setUnsavedChanges(false);
        toast({
          title: 'Success',
          description: 'Course published successfully',
        });
      },
      onError: () => {
        toast({
          title: 'Error',
          description: 'Failed to publish course',
          variant: 'destructive',
        });
      },
    });
  }, [courseId, stats, publishCourseMutation, toast]);

  // Get selected lesson
  const selectedLesson = localModules
    .flatMap((m) => m.lessons)
    .find((l) => l.id === selectedLessonId);

  if (isCourseLoading || isModulesLoading) {
    return (
      <div className="h-screen flex items-center justify-center">
        <div className="flex flex-col items-center gap-4">
          <Loader2 className="w-10 h-10 text-blue-600 animate-spin" />
          <p className="text-gray-600">Loading course builder...</p>
        </div>
      </div>
    );
  }

  if (!course) {
    return (
      <div className="h-screen flex items-center justify-center">
        <div className="text-center">
          <h2 className="text-2xl font-bold text-gray-900 mb-2">Course not found</h2>
          <p className="text-gray-600">The course you're looking for doesn't exist.</p>
        </div>
      </div>
    );
  }

  return (
    <div className="h-screen flex flex-col bg-gray-50">
      {/* Header */}
      <CourseHeader
        course={course}
        stats={stats}
        onSave={() => setUnsavedChanges(false)}
        onPublish={handlePublish}
        onPreview={() => window.open(`/courses/${course.id}`, '_blank')}
        onBack={() => onBack?.()}
        isPublishing={publishCourseMutation.isPending}
      />

      {/* Main Content */}
      <div className="flex-1 overflow-hidden">
        <div className="grid grid-cols-1 lg:grid-cols-3 h-full gap-6 p-6 max-w-7xl mx-auto w-full">
          {/* Left Panel - Course Structure */}
          <div className="lg:col-span-1 overflow-auto bg-white rounded-lg shadow-sm p-4">
            <h2 className="text-lg font-semibold text-gray-900 mb-4">Course Structure</h2>
            <ModuleList
              modules={localModules}
              courseId={courseId}
              selectedLessonId={selectedLessonId}
              onSelectLesson={setSelectedLessonId}
              onAddModule={handleAddModule}
              onUpdateModule={handleUpdateModule}
              onDeleteModule={handleDeleteModule}
              onReorderModules={handleReorderModules}
              onAddLesson={handleAddLesson}
              onUpdateLesson={handleUpdateLesson}
              onDeleteLesson={handleDeleteLesson}
              onReorderLessons={handleReorderLessons}
              isLoading={isModulesLoading}
            />
          </div>

          {/* Right Panel - Lesson Editor */}
          <div className="lg:col-span-2 rounded-lg shadow-sm overflow-hidden">
            <LessonEditor
              lesson={selectedLesson || null}
              onUpdate={handleUpdateLesson}
              isSaving={updateLessonMutation.isPending}
              hasUnsavedChanges={unsavedChanges}
            />
          </div>
        </div>
      </div>
    </div>
  );
}
