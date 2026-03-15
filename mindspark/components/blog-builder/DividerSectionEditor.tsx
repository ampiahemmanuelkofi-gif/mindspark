'use client';

import React from 'react';
import { DividerSection } from '@/lib/blogBuilderTypes';

interface DividerSectionEditorProps {
  section: DividerSection;
  onUpdate?: (updates: Partial<DividerSection>) => void;
}

export function DividerSectionEditor({ section }: DividerSectionEditorProps) {
  return (
    <div className="space-y-4">
      <div className="text-center text-gray-500 text-sm">
        <p>A horizontal line will be displayed when published</p>
      </div>

      {/* Preview */}
      <div className="flex items-center gap-4 py-4">
        <div className="flex-1 border-t-2 border-gray-300"></div>
        <span className="text-gray-400">✦</span>
        <div className="flex-1 border-t-2 border-gray-300"></div>
      </div>
    </div>
  );
}
