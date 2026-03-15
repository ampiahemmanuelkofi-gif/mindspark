'use client';

import React from 'react';
import { GripVertical, Copy, Trash2, ChevronDown } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Section } from '@/lib/blogBuilderTypes';

interface SectionCardProps {
  section: Section;
  onUpdate: (updates: Partial<Section>) => void;
  onDelete: () => void;
  onDuplicate: () => void;
  isSelected: boolean;
  onSelect: () => void;
  children: React.ReactNode;
  isCollapsed?: boolean;
  onCollapse?: (collapsed: boolean) => void;
}

export function SectionCard({
  section,
  onUpdate,
  onDelete,
  onDuplicate,
  isSelected,
  onSelect,
  children,
  isCollapsed = false,
  onCollapse,
}: SectionCardProps) {
  const { attributes, listeners, setNodeRef, transform, isDragging } = useSortable({
    id: section.id,
  });

  const style = {
    transform: CSS.Transform.toString(transform),
    opacity: isDragging ? 0.5 : 1,
  };

  return (
    <div
      ref={setNodeRef}
      style={style}
      onClick={onSelect}
      className={`relative border rounded-lg transition-all ${
        isSelected
          ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-200'
          : isDragging
            ? 'border-gray-300 bg-gray-50'
            : 'border-gray-200 bg-white hover:border-gray-300'
      }`}
    >
      {/* Header with controls */}
      <div className="flex items-center gap-2 p-3 border-b border-gray-200 bg-gray-50">
        {/* Drag handle */}
        <button
          {...attributes}
          {...listeners}
          className="cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-600 p-1"
          title="Drag to reorder"
        >
          <GripVertical size={18} />
        </button>

        {/* Section type label */}
        <span className="text-xs font-semibold text-gray-600 uppercase tracking-wide">
          {section.type}
        </span>

        {/* Spacer */}
        <div className="flex-1" />

        {/* Action buttons */}
        <div className="flex items-center gap-1">
          {/* Duplicate */}
          <Button
            size="sm"
            variant="ghost"
            className="h-7 w-7 p-0"
            onClick={(e) => {
              e.stopPropagation();
              onDuplicate();
            }}
            title="Duplicate section"
          >
            <Copy size={16} className="text-gray-500" />
          </Button>

          {/* Collapse */}
          {onCollapse && (
            <Button
              size="sm"
              variant="ghost"
              className="h-7 w-7 p-0"
              onClick={(e) => {
                e.stopPropagation();
                onCollapse(!isCollapsed);
              }}
              title={isCollapsed ? 'Expand section' : 'Collapse section'}
            >
              <ChevronDown
                size={16}
                className={`text-gray-500 transition-transform ${
                  isCollapsed ? '-rotate-90' : ''
                }`}
              />
            </Button>
          )}

          {/* Delete */}
          <Button
            size="sm"
            variant="ghost"
            className="h-7 w-7 p-0 text-red-500 hover:bg-red-50 hover:text-red-600"
            onClick={(e) => {
              e.stopPropagation();
              if (confirm('Delete this section?')) {
                onDelete();
              }
            }}
            title="Delete section"
          >
            <Trash2 size={16} />
          </Button>
        </div>
      </div>

      {/* Content */}
      {!isCollapsed && <div className="p-4">{children}</div>}
    </div>
  );
}
