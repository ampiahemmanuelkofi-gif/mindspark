'use client';

import React, { useState, useCallback } from 'react';
import {
  DndContext,
  closestCenter,
  KeyboardSensor,
  PointerSensor,
  useSensor,
  useSensors,
  DragEndEvent,
} from '@dnd-kit/core';
import { arrayMove, SortableContext, sortableKeyboardCoordinates, verticalListSortingStrategy } from '@dnd-kit/sortable';
import { Module, Lesson } from '@/lib/types';
import { reorderItems, createOrderMap } from '@/lib/courseBuilderUtils';
import ModuleItem from './ModuleItem';
import { Button } from '@/components/ui/button';
import { Plus } from 'lucide-react';

interface ModuleListProps {
  modules: Module[];
  courseId: number;
  selectedLessonId?: number;
  onSelectLesson: (lessonId: number) => void;
  onAddModule: () => void;
  onUpdateModule: (moduleId: number, data: Partial<Module>) => void;
  onDeleteModule: (moduleId: number) => void;
  onReorderModules: (order: Record<number, number>) => void;
  onAddLesson: (moduleId: number) => void;
  onUpdateLesson: (lessonId: number, data: Partial<Lesson>) => void;
  onDeleteLesson: (lessonId: number) => void;
  onReorderLessons: (moduleId: number, order: Record<number, number>) => void;
  isLoading?: boolean;
}

export default function ModuleList({
  modules,
  courseId,
  selectedLessonId,
  onSelectLesson,
  onAddModule,
  onUpdateModule,
  onDeleteModule,
  onReorderModules,
  onAddLesson,
  onUpdateLesson,
  onDeleteLesson,
  onReorderLessons,
  isLoading,
}: ModuleListProps) {
  const [expandedModules, setExpandedModules] = useState<Set<number>>(
    new Set(modules.map((m) => m.id))
  );

  const sensors = useSensors(
    useSensor(PointerSensor, {
      distance: 8,
    }),
    useSensor(KeyboardSensor, {
      coordinateGetter: sortableKeyboardCoordinates,
    })
  );

  const toggleModuleExpand = useCallback((moduleId: number) => {
    setExpandedModules((prev) => {
      const next = new Set(prev);
      if (next.has(moduleId)) {
        next.delete(moduleId);
      } else {
        next.add(moduleId);
      }
      return next;
    });
  }, []);

  const handleDragEnd = (event: DragEndEvent) => {
    const { active, over } = event;

    if (!over || active.id === over.id) return;

    const activeIndex = modules.findIndex((m) => m.id === active.id);
    const overIndex = modules.findIndex((m) => m.id === over.id);

    if (activeIndex !== -1 && overIndex !== -1) {
      const newModules = arrayMove(modules, activeIndex, overIndex);
      const orderMap = createOrderMap(newModules);
      onReorderModules(orderMap);
    }
  };

  if (isLoading) {
    return (
      <div className="space-y-3">
        {[1, 2, 3].map((i) => (
          <div key={i} className="h-16 bg-gray-200 rounded-lg animate-pulse" />
        ))}
      </div>
    );
  }

  const moduleIds = modules.map((m) => `module-${m.id}`);

  return (
    <div className="space-y-4">
      <DndContext
        sensors={sensors}
        collisionDetection={closestCenter}
        onDragEnd={handleDragEnd}
      >
        <SortableContext
          items={moduleIds}
          strategy={verticalListSortingStrategy}
        >
          <div className="space-y-3">
            {modules.map((module) => (
              <ModuleItem
                key={module.id}
                module={module}
                isExpanded={expandedModules.has(module.id)}
                onToggleExpand={() => toggleModuleExpand(module.id)}
                selectedLessonId={selectedLessonId}
                onSelectLesson={onSelectLesson}
                onUpdateModule={onUpdateModule}
                onDeleteModule={onDeleteModule}
                onAddLesson={onAddLesson}
                onUpdateLesson={onUpdateLesson}
                onDeleteLesson={onDeleteLesson}
                onReorderLessons={onReorderLessons}
              />
            ))}
          </div>
        </SortableContext>
      </DndContext>

      <Button
        onClick={onAddModule}
        variant="outline"
        className="w-full"
      >
        <Plus className="w-4 h-4 mr-2" />
        Add Module
      </Button>
    </div>
  );
}
