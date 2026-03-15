// Additional Custom Hooks for Course Builder

import { useState, useCallback, useEffect } from 'react';
import { Lesson, Module } from '@/lib/types';
import { debounce } from '@/lib/courseBuilderUtils';

/**
 * Hook for tracking unsaved changes in course builder
 */
export function useUnsavedChanges() {
  const [hasChanges, setHasChanges] = useState(false);

  const markChanged = useCallback(() => {
    setHasChanges(true);
  }, []);

  const markSaved = useCallback(() => {
    setHasChanges(false);
  }, []);

  const reset = useCallback(() => {
    setHasChanges(false);
  }, []);

  return { hasChanges, markChanged, markSaved, reset };
}

/**
 * Hook for form state management
 */
export function useLessonForm(initialLesson: Lesson | null) {
  const [formData, setFormData] = useState<Partial<Lesson> | null>(initialLesson);
  const [isDirty, setIsDirty] = useState(false);

  useEffect(() => {
    setFormData(initialLesson);
    setIsDirty(false);
  }, [initialLesson]);

  const updateField = useCallback(
    (field: keyof Lesson, value: any) => {
      setFormData((prev) => (prev ? { ...prev, [field]: value } : null));
      setIsDirty(true);
    },
    []
  );

  const reset = useCallback(() => {
    setFormData(initialLesson);
    setIsDirty(false);
  }, [initialLesson]);

  return { formData, isDirty, updateField, reset, setFormData };
}

/**
 * Hook for tracking selected items with validation
 */
export function useSelection<T extends { id: number }>(
  items: T[],
  initialId?: number
) {
  const [selectedId, setSelectedId] = useState<number | undefined>(initialId);

  const select = useCallback((id: number) => {
    const item = items.find((i) => i.id === id);
    if (item) {
      setSelectedId(id);
    }
  }, [items]);

  const clear = useCallback(() => {
    setSelectedId(undefined);
  }, []);

  const getSelected = useCallback(
    () => items.find((i) => i.id === selectedId),
    [items, selectedId]
  );

  return { selectedId, select, clear, getSelected };
}

/**
 * Hook for debounced async operations (autosave)
 */
export function useDebouncedAsync<T, R>(
  asyncFn: (arg: T) => Promise<R>,
  delayMs: number = 2000
) {
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState<Error | null>(null);

  const debouncedFn = useCallback(
    debounce(async (arg: T) => {
      try {
        setIsLoading(true);
        setError(null);
        await asyncFn(arg);
      } catch (err) {
        setError(err instanceof Error ? err : new Error(String(err)));
      } finally {
        setIsLoading(false);
      }
    }, delayMs),
    [asyncFn, delayMs]
  );

  return { debouncedFn, isLoading, error };
}

/**
 * Hook for managing module and lesson expansion state
 */
export function useExpandedModules(moduleIds: number[]) {
  const [expanded, setExpanded] = useState<Set<number>>(
    new Set(moduleIds)
  );

  const toggle = useCallback((moduleId: number) => {
    setExpanded((prev) => {
      const next = new Set(prev);
      if (next.has(moduleId)) {
        next.delete(moduleId);
      } else {
        next.add(moduleId);
      }
      return next;
    });
  }, []);

  const expandAll = useCallback(() => {
    setExpanded(new Set(moduleIds));
  }, [moduleIds]);

  const collapseAll = useCallback(() => {
    setExpanded(new Set());
  }, []);

  const isExpanded = useCallback(
    (moduleId: number) => expanded.has(moduleId),
    [expanded]
  );

  return { expanded, toggle, expandAll, collapseAll, isExpanded };
}

/**
 * Hook for tracking drag state
 */
export function useDragState() {
  const [isDragging, setIsDragging] = useState(false);
  const [draggedItemId, setDraggedItemId] = useState<string | number | null>(null);

  const startDrag = useCallback((id: string | number) => {
    setIsDragging(true);
    setDraggedItemId(id);
  }, []);

  const endDrag = useCallback(() => {
    setIsDragging(false);
    setDraggedItemId(null);
  }, []);

  return { isDragging, draggedItemId, startDrag, endDrag };
}

/**
 * Hook for managing inline editing state
 */
export function useInlineEdit(initialValue: string) {
  const [isEditing, setIsEditing] = useState(false);
  const [value, setValue] = useState(initialValue);
  const [tempValue, setTempValue] = useState(initialValue);

  useEffect(() => {
    setValue(initialValue);
    setTempValue(initialValue);
  }, [initialValue]);

  const startEdit = useCallback(() => {
    setTempValue(value);
    setIsEditing(true);
  }, [value]);

  const save = useCallback(() => {
    if (tempValue.trim()) {
      setValue(tempValue.trim());
      setIsEditing(false);
      return true;
    }
    return false;
  }, [tempValue]);

  const cancel = useCallback(() => {
    setTempValue(value);
    setIsEditing(false);
  }, [value]);

  return {
    isEditing,
    value,
    tempValue,
    setTempValue,
    startEdit,
    save,
    cancel,
  };
}

/**
 * Hook for permission checking
 */
export function usePermissions() {
  const canEditCourse = useCallback(() => {
    // Implement based on your auth system
    return true;
  }, []);

  const canPublish = useCallback(() => {
    // Add permission logic
    return true;
  }, []);

  const canDelete = useCallback(() => {
    // Add permission logic
    return true;
  }, []);

  return { canEditCourse, canPublish, canDelete };
}

/**
 * Hook for managing multiple selections
 */
export function useMultiSelect<T extends { id: number }>(
  items: T[] = []
) {
  const [selected, setSelected] = useState<Set<number>>(new Set());

  const toggle = useCallback((id: number) => {
    setSelected((prev) => {
      const next = new Set(prev);
      if (next.has(id)) {
        next.delete(id);
      } else {
        next.add(id);
      }
      return next;
    });
  }, []);

  const selectAll = useCallback(() => {
    setSelected(new Set(items.map((i) => i.id)));
  }, [items]);

  const deselectAll = useCallback(() => {
    setSelected(new Set());
  }, []);

  const getSelected = useCallback(
    () => items.filter((i) => selected.has(i.id)),
    [items, selected]
  );

  const isSelected = useCallback(
    (id: number) => selected.has(id),
    [selected]
  );

  return {
    selected,
    toggle,
    selectAll,
    deselectAll,
    getSelected,
    isSelected,
    count: selected.size,
  };
}

/**
 * Hook for managing pagination
 */
export function usePagination(totalItems: number, pageSize: number = 10) {
  const [currentPage, setCurrentPage] = useState(1);

  const totalPages = Math.ceil(totalItems / pageSize);
  const startIndex = (currentPage - 1) * pageSize;
  const endIndex = Math.min(startIndex + pageSize, totalItems);

  const goToPage = useCallback((page: number) => {
    setCurrentPage(Math.max(1, Math.min(page, totalPages)));
  }, [totalPages]);

  const nextPage = useCallback(() => {
    goToPage(currentPage + 1);
  }, [currentPage, goToPage]);

  const prevPage = useCallback(() => {
    goToPage(currentPage - 1);
  }, [currentPage, goToPage]);

  const reset = useCallback(() => {
    setCurrentPage(1);
  }, []);

  return {
    currentPage,
    totalPages,
    startIndex,
    endIndex,
    goToPage,
    nextPage,
    prevPage,
    reset,
    hasNextPage: currentPage < totalPages,
    hasPrevPage: currentPage > 1,
  };
}
