'use client';

import React from 'react';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { HeadingSection, HEADING_LEVELS } from '@/lib/blogBuilderTypes';

interface HeadingSectionEditorProps {
  section: HeadingSection;
  onUpdate: (updates: Partial<HeadingSection>) => void;
}

export function HeadingSectionEditor({ section, onUpdate }: HeadingSectionEditorProps) {
  return (
    <div className="space-y-3">
      <div className="flex items-center gap-3">
        <div className="w-32">
          <label className="block text-sm font-medium text-gray-700 mb-1">
            Level
          </label>
          <Select
            value={section.level.toString()}
            onValueChange={(value) => onUpdate({ level: parseInt(value) as HeadingSection['level'] })}
          >
            <SelectTrigger>
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {HEADING_LEVELS.map((level) => (
                <SelectItem key={level} value={level.toString()}>
                  H{level}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>
        <div className="flex-1">
          <label className="block text-sm font-medium text-gray-700 mb-1">
            Heading Text
          </label>
          <Input
            value={section.content}
            onChange={(e) => onUpdate({ content: e.target.value })}
            placeholder="Enter your heading..."
            className={`text-${section.level === 1 ? '3xl' : section.level === 2 ? '2xl' : section.level === 3 ? 'xl' : 'lg'} font-bold`}
          />
        </div>
      </div>
    </div>
  );
}
