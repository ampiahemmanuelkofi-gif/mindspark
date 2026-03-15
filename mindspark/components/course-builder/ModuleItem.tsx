'use client';

import React, { useState } from 'react';
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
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
import { createOrderMap } from '@/lib/courseBuilderUtils';
import LessonItem from './LessonItem';
import { Card } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  ChevronDown,
  ChevronRight,
  Plus,
  Trash2,
  GripVertical,
  Edit2,
  Check,
  X,
} from 'lucide-react';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog';

interface ModuleItemProps {
  module: Module;
  isExpanded: boolean;
  onToggleExpand: () => void;
  selectedLessonId?: number;
  onSelectLesson: (lessonId: number) => void;
  onUpdateModule: (moduleId: number, data: Partial<Module>) => void;
  onDeleteModule: (moduleId: number) => void;
  onAddLesson: (moduleId: number) => void;
  onUpdateLesson: (lessonId: number, data: Partial<Lesson>) => void;
  onDeleteLesson: (lessonId: number) => void;
  onReorderLessons: (moduleId: number, order: Record<number, number>) => void;
}

export default function ModuleItem({
  module,
  isExpanded,
  onToggleExpand,
  selectedLessonId,
  onSelectLesson,
  onUpdateModule,
  onDeleteModule,
  onAddLesson,
  onUpdateLesson,
  onDeleteLesson,
  onReorderLessons,
}: ModuleItemProps) {
  const {
    attributes,
    listeners,
    setNodeRef,
    transform,
    transition,
    isDragging,
  } = useSortable({ id: `module-${module.id}` });

  const [isEditingTitle, setIsEditingTitle] = useState(false);
  const [editTitle, setEditTitle] = useState(module.title);
  const [showDeleteDialog, setShowDeleteDialog] = useState(false);

  const sensors = useSensors(
    useSensor(PointerSensor, { distance: 8 }),
    useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates })
  );

  const style = {
    transform: CSS.Transform.toString(transform),
    transition,
    opacity: isDragging ? 0.5 : 1,
  };

  const handleSaveTitle = () => {
    if (editTitle.trim() && editTitle !== module.title) {
      onUpdateModule(module.id, { title: editTitle.trim() });
    } else {
      setEditTitle(module.title);
    }
    setIsEditingTitle(false);
  };

  const handleDragEnd = (event: DragEndEvent) => {
    const { active, over } = event;

    if (!over || active.id === over.id) return;

    const activeIndex = module.lessons.findIndex((l) => l.id === active.id);
    const overIndex = module.lessons.findIndex((l) => l.id === over.id);

    if (activeIndex !== -1 && overIndex !== -1) {
      const newLessons = arrayMove(module.lessons, activeIndex, overIndex);
      const orderMap = createOrderMap(newLessons);
      onReorderLessons(module.id, orderMap);
    }
  };

  const lessonIds = module.lessons.map((l) => `lesson-${l.id}`);

  return (
    <>
      <div
        ref={setNodeRef}
        style={style}
        className={`rounded-lg border transition-colors ${
          isDragging ? 'border-blue-400 bg-blue-50' : 'border-gray-200 bg-white'
        }`}
      >
        {/* Module Header */}
        <div className="flex items-center gap-2 p-4 hover:bg-gray-50">
          <button
            {...listeners}
            {...attributes}
            className="cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-600"
          >
            <GripVertical className="w-4 h-4" />
          </button>

          <button
            onClick={onToggleExpand}
            className="flex-shrink-0 text-gray-600 hover:text-gray-900"
          >
            {isExpanded ? (
              <ChevronDown className="w-5 h-5" />
            ) : (
              <ChevronRight className="w-5 h-5" />
            )}
          </button>

          <div className="flex-1 min-w-0">
            {isEditingTitle ? (
              <Input
                autoFocus
                value={editTitle}
                onChange={(e) => setEditTitle(e.target.value)}
                className="h-8"
                onBlur={handleSaveTitle}
                onKeyDown={(e) => {
                  if (e.key === 'Enter') handleSaveTitle();
                  if (e.key === 'Escape') {
                    setEditTitle(module.title);
                    setIsEditingTitle(false);
                  }
                }}
              />
            ) : (
              <h3 className="font-semibold text-gray-900 truncate">{module.title}</h3>
            )}
          </div>

          <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
            {module.lessons.length} lesson{module.lessons.length !== 1 ? 's' : ''}
          </span>

          <Button
            size="sm"
            variant="ghost"
            onClick={() => setIsEditingTitle(true)}
          >
            <Edit2 className="w-4 h-4" />
          </Button>

          <Button
            size="sm"
            variant="ghost"
            onClick={() => setShowDeleteDialog(true)}
            className="text-red-600 hover:text-red-700 hover:bg-red-50"
          >
            <Trash2 className="w-4 h-4" />
          </Button>
        </div>

        {/* Lessons List */}
        {isExpanded && (
          <div className="border-t border-gray-200 bg-gray-50 p-4">
            <DndContext
              sensors={sensors}
              collisionDetection={closestCenter}
              onDragEnd={handleDragEnd}
            >
              <SortableContext
                items={lessonIds}
                strategy={verticalListSortingStrategy}
              >
                <div className="space-y-2 mb-4">
                  {module.lessons.map((lesson) => (
                    <LessonItem
                      key={lesson.id}
                      lesson={lesson}
                      isSelected={selectedLessonId === lesson.id}
                      onSelect={() => onSelectLesson(lesson.id)}
                      onUpdateLesson={onUpdateLesson}
                      onDeleteLesson={onDeleteLesson}
                    />
                  ))}
                </div>
              </SortableContext>
            </DndContext>

            <Button
              size="sm"
              variant="outline"
              onClick={() => onAddLesson(module.id)}
              className="w-full"
            >
              <Plus className="w-4 h-4 mr-2" />
              Add Lesson
            </Button>
          </div>
        )}
      </div>

      {/* Delete Confirmation Dialog */}
      <AlertDialog open={showDeleteDialog} onOpenChange={setShowDeleteDialog}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Delete Module?</AlertDialogTitle>
            <AlertDialogDescription>
              This will permanently delete "{module.title}" and all {module.lessons.length} lesson
              {module.lessons.length !== 1 ? 's' : ''} in it. This action cannot be undone.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <div className="flex gap-3 justify-end">
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            <AlertDialogAction
              onClick={() => {
                onDeleteModule(module.id);
                setShowDeleteDialog(false);
              }}
              className="bg-red-600 hover:bg-red-700"
            >
              Delete
            </AlertDialogAction>
          </div>
        </AlertDialogContent>
      </AlertDialog>
    </>
  );
}
