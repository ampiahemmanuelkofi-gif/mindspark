'use client';

import React from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { X, Plus } from 'lucide-react';
import { BulletListSection, NumberedListSection } from '@/lib/blogBuilderTypes';

interface ListSectionEditorProps {
  section: BulletListSection | NumberedListSection;
  onUpdate: (updates: Partial<BulletListSection | NumberedListSection>) => void;
}

export function ListSectionEditor({ section, onUpdate }: ListSectionEditorProps) {
  const handleItemChange = (index: number, value: string) => {
    const newItems = [...section.items];
    newItems[index] = value;
    onUpdate({ items: newItems });
  };

  const handleAddItem = () => {
    onUpdate({ items: [...section.items, ''] });
  };

  const handleRemoveItem = (index: number) => {
    const newItems = section.items.filter((_, i) => i !== index);
    onUpdate({ items: newItems });
  };

  const isBullets = section.type === 'bullet-list';

  return (
    <div className="space-y-3">
      <div className="space-y-2">
        {section.items.map((item, index) => (
          <div key={index} className="flex items-start gap-2">
            <span className="text-gray-600 font-medium mt-2 w-6 text-right">
              {isBullets ? '•' : `${index + 1}.`}
            </span>
            <Input
              value={item}
              onChange={(e) => handleItemChange(index, e.target.value)}
              placeholder={`${isBullets ? 'Bullet' : 'Item'} ${index + 1}...`}
              className="flex-1"
            />
            {section.items.length > 1 && (
              <Button
                type="button"
                variant="ghost"
                size="sm"
                onClick={() => handleRemoveItem(index)}
                className="text-red-500 hover:bg-red-50 p-2"
              >
                <X size={16} />
              </Button>
            )}
          </div>
        ))}
      </div>

      <Button
        type="button"
        variant="outline"
        size="sm"
        onClick={handleAddItem}
        className="w-full"
      >
        <Plus size={16} className="mr-2" />
        Add Item
      </Button>

      {/* Preview */}
      {section.items.some((item) => item.trim()) && (
        <div className="mt-4 p-4 bg-gray-50 rounded border">
          {isBullets ? (
            <ul className="list-disc list-inside space-y-1 text-gray-700">
              {section.items.map((item, index) => (
                item.trim() && <li key={index}>{item}</li>
              ))}
            </ul>
          ) : (
            <ol className="list-decimal list-inside space-y-1 text-gray-700">
              {section.items.map((item, index) => (
                item.trim() && <li key={index}>{item}</li>
              ))}
            </ol>
          )}
        </div>
      )}
    </div>
  );
}
