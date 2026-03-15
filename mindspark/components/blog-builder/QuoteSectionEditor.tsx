'use client';

import React from 'react';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { QuoteSection } from '@/lib/blogBuilderTypes';

interface QuoteSectionEditorProps {
  section: QuoteSection;
  onUpdate: (updates: Partial<QuoteSection>) => void;
}

export function QuoteSectionEditor({ section, onUpdate }: QuoteSectionEditorProps) {
  return (
    <div className="space-y-3">
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">
          Quote Text *
        </label>
        <Textarea
          value={section.text}
          onChange={(e) => onUpdate({ text: e.target.value })}
          placeholder="Enter the quote here..."
          rows={4}
        />
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">
          Author (Optional)
        </label>
        <Input
          value={section.author || ''}
          onChange={(e) => onUpdate({ author: e.target.value })}
          placeholder="Who said this quote?"
        />
      </div>

      {/* Preview */}
      {section.text && (
        <div className="mt-4 p-4 border-l-4 border-blue-500 bg-blue-50 italic text-gray-700">
          <p className="mb-2">"{section.text}"</p>
          {section.author && <p className="text-sm font-semibold text-gray-600">— {section.author}</p>}
        </div>
      )}
    </div>
  );
}
