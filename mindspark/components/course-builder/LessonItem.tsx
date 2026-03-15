'use client';

import React, { useState } from 'react';
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Lesson } from '@/lib/types';
import { formatDuration } from '@/lib/courseBuilderUtils';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  GripVertical,
  Trash2,
  Edit2,
  Video,
  FileText,
  Clock,
  Eye,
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

interface LessonItemProps {
  lesson: Lesson;
  isSelected: boolean;
  onSelect: () => void;
  onUpdateLesson: (lessonId: number, data: Partial<Lesson>) => void;
  onDeleteLesson: (lessonId: number) => void;
}

export default function LessonItem({
  lesson,
  isSelected,
  onSelect,
  onUpdateLesson,
  onDeleteLesson,
}: LessonItemProps) {
  const {
    attributes,
    listeners,
    setNodeRef,
    transform,
    transition,
    isDragging,
  } = useSortable({ id: `lesson-${lesson.id}` });

  const [isEditingTitle, setIsEditingTitle] = useState(false);
  const [editTitle, setEditTitle] = useState(lesson.title);
  const [showDeleteDialog, setShowDeleteDialog] = useState(false);

  const style = {
    transform: CSS.Transform.toString(transform),
    transition,
    opacity: isDragging ? 0.5 : 1,
  };

  const handleSaveTitle = () => {
    if (editTitle.trim() && editTitle !== lesson.title) {
      onUpdateLesson(lesson.id, { title: editTitle.trim() });
    } else {
      setEditTitle(lesson.title);
    }
    setIsEditingTitle(false);
  };

  return (
    <>
      <div
        ref={setNodeRef}
        style={style}
        onClick={onSelect}
        className={`flex items-center gap-3 p-3 rounded-lg border transition-all cursor-pointer ${
          isDragging
            ? 'border-blue-400 bg-blue-50 opacity-50'
            : isSelected
              ? 'border-blue-500 bg-blue-50'
              : 'border-gray-100 bg-white hover:bg-gray-50'
        }`}
      >
        <button
          {...listeners}
          {...attributes}
          onClick={(e) => e.stopPropagation()}
          className="cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-600 flex-shrink-0"
        >
          <GripVertical className="w-4 h-4" />
        </button>

        {/* Lesson Type Icon */}
        <div className="flex-shrink-0 text-gray-500">
          {lesson.video_url ? (
            <Video className="w-4 h-4" />
          ) : (
            <FileText className="w-4 h-4" />
          )}
        </div>

        {/* Lesson Title */}
        <div className="flex-1 min-w-0">
          {isEditingTitle ? (
            <Input
              autoFocus
              value={editTitle}
              onChange={(e) => setEditTitle(e.target.value)}
              className="h-7 text-sm"
              onClick={(e) => e.stopPropagation()}
              onBlur={handleSaveTitle}
              onKeyDown={(e) => {
                if (e.key === 'Enter') handleSaveTitle();
                if (e.key === 'Escape') {
                  setEditTitle(lesson.title);
                  setIsEditingTitle(false);
                }
              }}
            />
          ) : (
            <p className="text-sm font-medium text-gray-900 truncate">{lesson.title}</p>
          )}
        </div>

        {/* Duration Badge */}
        {lesson.duration_minutes > 0 && (
          <div className="flex items-center gap-1 text-xs text-gray-600 flex-shrink-0">
            <Clock className="w-3 h-3" />
            {formatDuration(lesson.duration_minutes)}
          </div>
        )}

        {/* Free Badge */}
        {lesson.is_free && (
          <span className="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-green-100 text-green-800 flex-shrink-0">
            Free
          </span>
        )}

        {/* Actions */}
        <div className="flex gap-1 flex-shrink-0">
          <Button
            size="sm"
            variant="ghost"
            onClick={(e) => {
              e.stopPropagation();
              setIsEditingTitle(true);
            }}
            className="h-7 w-7 p-0"
          >
            <Edit2 className="w-3 h-3" />
          </Button>

          <Button
            size="sm"
            variant="ghost"
            onClick={(e) => {
              e.stopPropagation();
              setShowDeleteDialog(true);
            }}
            className="h-7 w-7 p-0 text-red-600 hover:text-red-700 hover:bg-red-50"
          >
            <Trash2 className="w-3 h-3" />
          </Button>
        </div>
      </div>

      {/* Delete Confirmation Dialog */}
      <AlertDialog open={showDeleteDialog} onOpenChange={setShowDeleteDialog}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Delete Lesson?</AlertDialogTitle>
            <AlertDialogDescription>
              This will permanently delete "{lesson.title}". This action cannot be undone.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <div className="flex gap-3 justify-end">
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            <AlertDialogAction
              onClick={() => {
                onDeleteLesson(lesson.id);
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
