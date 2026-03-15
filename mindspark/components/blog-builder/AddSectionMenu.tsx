'use client';

import React from 'react';
import { Button } from '@/components/ui/button';
import { Plus } from 'lucide-react';
import { BLOG_BUILDER_CONFIG } from '@/lib/blogBuilderConfig';
import { SectionType } from '@/lib/blogBuilderTypes';

interface AddSectionMenuProps {
  onAddSection: (type: SectionType) => void;
}

export function AddSectionMenu({ onAddSection }: AddSectionMenuProps) {
  const [isOpen, setIsOpen] = React.useState(false);

  return (
    <div className="relative inline-block w-full">
      <Button
        onClick={() => setIsOpen(!isOpen)}
        variant="outline"
        className="w-full justify-center border-dashed border-2"
      >
        <Plus size={18} className="mr-2" />
        Add Section
      </Button>

      {isOpen && (
        <div className="absolute top-full left-0 right-0 mt-2 bg-white border rounded-lg shadow-lg z-10">
          <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-1 p-2">
            {BLOG_BUILDER_CONFIG.SECTION_TYPES.map((sectionType) => (
              <button
                key={sectionType.id}
                onClick={() => {
                  onAddSection(sectionType.id as SectionType);
                  setIsOpen(false);
                }}
                className="flex flex-col items-center gap-1 p-3 rounded hover:bg-blue-50 transition-colors text-center"
              >
                <span className="text-2xl">{sectionType.icon}</span>
                <span className="text-xs font-medium text-gray-700">
                  {sectionType.label}
                </span>
              </button>
            ))}
          </div>
        </div>
      )}

      {/* Close menu when clicking outside */}
      {isOpen && (
        <div
          className="fixed inset-0 z-[5]"
          onClick={() => setIsOpen(false)}
        />
      )}
    </div>
  );
}
