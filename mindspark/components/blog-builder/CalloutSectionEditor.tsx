'use client';

import React from 'react';
import { Textarea } from '@/components/ui/textarea';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { CalloutSection, CalloutType } from '@/lib/blogBuilderTypes';
import { getCalloutIcon, getCalloutStyles } from '@/lib/blogBuilderUtils';

interface CalloutSectionEditorProps {
  section: CalloutSection;
  onUpdate: (updates: Partial<CalloutSection>) => void;
}

export function CalloutSectionEditor({ section, onUpdate }: CalloutSectionEditorProps) {
  const styles = getCalloutStyles(section.calloutType);
  const icon = getCalloutIcon(section.calloutType);

  return (
    <div className="space-y-4">
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">
          Callout Type
        </label>
        <Select
          value={section.calloutType}
          onValueChange={(value: CalloutType) => onUpdate({ calloutType: value })}
        >
          <SelectTrigger>
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="tip">💡 Tip</SelectItem>
            <SelectItem value="important">⚠️ Important</SelectItem>
            <SelectItem value="note">📝 Note</SelectItem>
          </SelectContent>
        </Select>
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">
          Content
        </label>
        <Textarea
          value={section.content}
          onChange={(e) => onUpdate({ content: e.target.value })}
          placeholder="Write your message here..."
          rows={4}
        />
      </div>

      {/* Preview */}
      {section.content && (
        <div className={`mt-4 p-4 rounded ${styles.bg} ${styles.border}`}>
          <div className="flex gap-3">
            <span className="text-2xl flex-shrink-0">{icon}</span>
            <div>
              <h4 className={`font-semibold capitalize mb-1 ${styles.text}`}>
                {section.calloutType}
              </h4>
              <p className={styles.text}>{section.content}</p>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
