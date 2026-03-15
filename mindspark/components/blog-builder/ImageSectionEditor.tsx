'use client';

import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Upload, Image as ImageIcon, X } from 'lucide-react';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ImageSection, ImageAlignment } from '@/lib/blogBuilderTypes';
import { MediaLibraryModal } from './MediaLibraryModal';

interface ImageSectionEditorProps {
  section: ImageSection;
  onUpdate: (updates: Partial<ImageSection>) => void;
}

export function ImageSectionEditor({ section, onUpdate }: ImageSectionEditorProps) {
  const [showMediaLibrary, setShowMediaLibrary] = useState(false);
  const [urlInput, setUrlInput] = useState('');

  const handleFileUpload = (event: React.ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0];
    if (file) {
      const url = URL.createObjectURL(file);
      onUpdate({ url });
    }
  };

  const handleUrlSubmit = () => {
    if (urlInput.trim()) {
      onUpdate({ url: urlInput.trim() });
      setUrlInput('');
    }
  };

  const handleMediaSelect = (mediaItems: any[]) => {
    if (mediaItems[0]) {
      onUpdate({ url: mediaItems[0].url });
      setShowMediaLibrary(false);
    }
  };

  return (
    <div className="space-y-4">
      {/* Current Image Preview */}
      {section.url && (
        <div className="relative">
          <img
            src={section.url}
            alt={section.alt || 'Preview'}
            className="w-full rounded-lg border"
          />
          <Button
            type="button"
            variant="destructive"
            size="sm"
            className="absolute top-2 right-2"
            onClick={() => onUpdate({ url: '' })}
          >
            <X size={16} className="mr-1" />
            Remove
          </Button>
        </div>
      )}

      {/* Upload Options */}
      {!section.url && (
        <div className="border-2 border-dashed rounded-lg p-6 bg-gray-50">
          <div className="text-center">
            <ImageIcon size={48} className="mx-auto mb-3 text-gray-400" />
            <p className="text-gray-600 mb-4">Add an image to your post</p>

            <div className="flex flex-col sm:flex-row gap-3 justify-center">
              <Button
                type="button"
                variant="outline"
                asChild
              >
                <label className="cursor-pointer">
                  <Upload size={16} className="mr-2" />
                  Upload
                  <input
                    type="file"
                    accept="image/*"
                    onChange={handleFileUpload}
                    className="hidden"
                  />
                </label>
              </Button>

              <Button
                type="button"
                variant="outline"
                onClick={() => setShowMediaLibrary(true)}
              >
                <ImageIcon size={16} className="mr-2" />
                From Library
              </Button>
            </div>

            <div className="relative my-4">
              <div className="absolute inset-0 flex items-center">
                <div className="w-full border-t border-gray-300"></div>
              </div>
              <div className="relative flex justify-center text-sm">
                <span className="px-2 bg-gray-50 text-gray-500">or paste URL</span>
              </div>
            </div>

            <div className="flex gap-2">
              <Input
                placeholder="https://example.com/image.jpg"
                value={urlInput}
                onChange={(e) => setUrlInput(e.target.value)}
                onKeyPress={(e) => e.key === 'Enter' && handleUrlSubmit()}
              />
              <Button
                type="button"
                onClick={handleUrlSubmit}
                disabled={!urlInput.trim()}
              >
                Add
              </Button>
            </div>
          </div>
        </div>
      )}

      {/* Image Options */}
      {section.url && (
        <>
          <div className="space-y-3">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                Alt Text
              </label>
              <Input
                value={section.alt || ''}
                onChange={(e) => onUpdate({ alt: e.target.value })}
                placeholder="Brief description of the image..."
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                Caption (Optional)
              </label>
              <Input
                value={section.caption || ''}
                onChange={(e) => onUpdate({ caption: e.target.value })}
                placeholder="Image caption..."
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                Alignment
              </label>
              <Select
                value={section.alignment}
                onValueChange={(value) => onUpdate({ alignment: value as ImageAlignment })}
              >
                <SelectTrigger>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  <SelectItem value="left">Left</SelectItem>
                  <SelectItem value="center">Center</SelectItem>
                  <SelectItem value="right">Right</SelectItem>
                </SelectContent>
              </Select>
            </div>
          </div>
        </>
      )}

      {/* Media Library Modal */}
      <MediaLibraryModal
        isOpen={showMediaLibrary}
        onClose={() => setShowMediaLibrary(false)}
        onSelect={handleMediaSelect}
        multiple={false}
      />
    </div>
  );
}
