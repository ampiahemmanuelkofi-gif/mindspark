'use client';

import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Upload, Image as ImageIcon, X, GripVertical } from 'lucide-react';
import { GallerySection } from '@/lib/blogBuilderTypes';
import { MediaLibraryModal } from './MediaLibraryModal';
import { useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { DndContext, closestCenter, KeyboardSensor, PointerSensor, useSensor, useSensors } from '@dnd-kit/core';
import { SortableContext, verticalListSortingStrategy, arrayMove } from '@dnd-kit/sortable';

interface GallerySectionEditorProps {
  section: GallerySection;
  onUpdate: (updates: Partial<GallerySection>) => void;
}

interface GalleryImageItemProps {
  image: { id: string; url: string; caption?: string };
  onUpdate: (updates: Partial<{ id: string; url: string; caption?: string }>) => void;
  onRemove: () => void;
}

function GalleryImageItem({ image, onUpdate, onRemove }: GalleryImageItemProps) {
  const { attributes, listeners, setNodeRef, transform, isDragging } = useSortable({
    id: image.id,
  });

  const style = {
    transform: CSS.Transform.toString(transform),
    opacity: isDragging ? 0.5 : 1,
  };

  return (
    <div
      ref={setNodeRef}
      style={style}
      className="flex gap-3 p-3 border rounded-lg bg-white"
    >
      {/* Drag Handle */}
      <button
        {...attributes}
        {...listeners}
        className="cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-600 mt-1"
      >
        <GripVertical size={16} />
      </button>

      {/* Image Preview */}
      <div className="w-20 h-20 flex-shrink-0">
        <img
          src={image.url}
          alt={image.caption || 'Gallery image'}
          className="w-full h-full object-cover rounded border"
        />
      </div>

      {/* Caption Input */}
      <div className="flex-1">
        <Input
          value={image.caption || ''}
          onChange={(e) => onUpdate({ caption: e.target.value })}
          placeholder="Add caption..."
          className="text-sm"
        />
      </div>

      {/* Remove Button */}
      <Button
        type="button"
        variant="ghost"
        size="sm"
        onClick={onRemove}
        className="text-red-500 hover:bg-red-50"
      >
        <X size={16} />
      </Button>
    </div>
  );
}

export function GallerySectionEditor({ section, onUpdate }: GallerySectionEditorProps) {
  const [showMediaLibrary, setShowMediaLibrary] = useState(false);
  const [urlInput, setUrlInput] = useState('');

  const sensors = useSensors(
    useSensor(PointerSensor),
    useSensor(KeyboardSensor)
  );

  const handleFileUpload = (event: React.ChangeEvent<HTMLInputElement>) => {
    const files = event.target.files;
    if (files) {
      const newImages = Array.from(files).map((file) => ({
        id: Math.random().toString(36).substr(2, 9),
        url: URL.createObjectURL(file),
        caption: '',
      }));

      onUpdate({
        images: [...section.images, ...newImages],
      });
    }
  };

  const handleUrlSubmit = () => {
    if (urlInput.trim()) {
      const newImage = {
        id: Math.random().toString(36).substr(2, 9),
        url: urlInput.trim(),
        caption: '',
      };

      onUpdate({
        images: [...section.images, newImage],
      });
      setUrlInput('');
    }
  };

  const handleMediaSelect = (mediaItems: any[]) => {
    const newImages = mediaItems.map((item) => ({
      id: Math.random().toString(36).substr(2, 9),
      url: item.url,
      caption: '',
    }));

    onUpdate({
      images: [...section.images, ...newImages],
    });
    setShowMediaLibrary(false);
  };

  const handleImageUpdate = (imageId: string, updates: any) => {
    const updatedImages = section.images.map((img) =>
      img.id === imageId ? { ...img, ...updates } : img
    );
    onUpdate({ images: updatedImages });
  };

  const handleImageRemove = (imageId: string) => {
    const updatedImages = section.images.filter((img) => img.id !== imageId);
    onUpdate({ images: updatedImages });
  };

  const handleDragEnd = (event: any) => {
    const { active, over } = event;

    if (active.id !== over.id) {
      const oldIndex = section.images.findIndex((img) => img.id === active.id);
      const newIndex = section.images.findIndex((img) => img.id === over.id);

      onUpdate({
        images: arrayMove(section.images, oldIndex, newIndex),
      });
    }
  };

  return (
    <div className="space-y-4">
      {/* Add Images Section */}
      <div className="border rounded-lg p-4 bg-gray-50">
        <h4 className="font-medium text-gray-900 mb-3">Add Images</h4>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
          {/* Upload from Computer */}
          <div>
            <label className="block">
              <Button
                type="button"
                variant="outline"
                className="w-full h-16 flex flex-col items-center justify-center gap-2"
                asChild
              >
                <span>
                  <Upload size={20} />
                  <span className="text-sm">Upload</span>
                </span>
              </Button>
              <input
                type="file"
                accept="image/*"
                multiple
                onChange={handleFileUpload}
                className="hidden"
              />
            </label>
          </div>

          {/* From Media Library */}
          <Button
            type="button"
            variant="outline"
            className="h-16 flex flex-col items-center justify-center gap-2"
            onClick={() => setShowMediaLibrary(true)}
          >
            <ImageIcon size={20} />
            <span className="text-sm">Media Library</span>
          </Button>

          {/* Paste URL */}
          <div className="space-y-2">
            <Input
              placeholder="Paste image URL..."
              value={urlInput}
              onChange={(e) => setUrlInput(e.target.value)}
              onKeyPress={(e) => e.key === 'Enter' && handleUrlSubmit()}
            />
            <Button
              type="button"
              onClick={handleUrlSubmit}
              disabled={!urlInput.trim()}
              className="w-full"
              size="sm"
            >
              Add URL
            </Button>
          </div>
        </div>
      </div>

      {/* Gallery Images */}
      {section.images.length > 0 && (
        <div className="space-y-3">
          <h4 className="font-medium text-gray-900">Gallery Images ({section.images.length})</h4>

          <DndContext
            sensors={sensors}
            collisionDetection={closestCenter}
            onDragEnd={handleDragEnd}
          >
            <SortableContext
              items={section.images.map((img) => img.id)}
              strategy={verticalListSortingStrategy}
            >
              {section.images.map((image) => (
                <GalleryImageItem
                  key={image.id}
                  image={image}
                  onUpdate={(updates) => handleImageUpdate(image.id, updates)}
                  onRemove={() => handleImageRemove(image.id)}
                />
              ))}
            </SortableContext>
          </DndContext>
        </div>
      )}

      {section.images.length === 0 && (
        <div className="text-center py-8 text-gray-500">
          <ImageIcon size={48} className="mx-auto mb-4 opacity-50" />
          <p>No images added yet. Use the buttons above to add images to your gallery.</p>
        </div>
      )}

      {/* Media Library Modal */}
      <MediaLibraryModal
        isOpen={showMediaLibrary}
        onClose={() => setShowMediaLibrary(false)}
        onSelect={handleMediaSelect}
        multiple={true}
      />
    </div>
  );
}
