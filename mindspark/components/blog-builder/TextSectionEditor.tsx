'use client';

import React from 'react';
import { Textarea } from '@/components/ui/textarea';
import { TextSection } from '@/lib/blogBuilderTypes';

interface TextSectionEditorProps {
  section: TextSection;
  onUpdate: (updates: Partial<TextSection>) => void;
}

export function TextSectionEditor({ section, onUpdate }: TextSectionEditorProps) {
  return (
    <div className="space-y-3">
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-2">
          Content
        </label>
        <Textarea
          value={section.content}
          onChange={(e) => onUpdate({ content: e.target.value })}
          placeholder="Write your content here..."
          className="min-h-[200px] font-system"
          rows={8}
        />
        <p className="text-xs text-gray-500 mt-1">
          Supports markdown formatting (bold with **text**, italic with *text*, etc.)
        </p>
      </div>
    </div>
  );
}
