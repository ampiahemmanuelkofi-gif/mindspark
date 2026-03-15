'use client';

import React, { useState, useEffect, useCallback } from 'react';
import { Lesson } from '@/lib/types';
import { debounce, generateSlug, getEmbedUrl, getYoutubeThumbnail, formatDuration } from '@/lib/courseBuilderUtils';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Label } from '@/components/ui/label';
import { Card } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Switch } from '@/components/ui/switch';
import {
  Save,
  Video,
  FileText,
  Calendar,
  Eye,
  Download,
  AlertCircle,
} from 'lucide-react';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog';

interface LessonEditorProps {
  lesson: Lesson | null;
  onUpdate: (lessonId: number, data: Partial<Lesson>) => void;
  isSaving?: boolean;
  hasUnsavedChanges?: boolean;
  onAutoSave?: (data: Partial<Lesson>) => void;
}

export default function LessonEditor({
  lesson,
  onUpdate,
  isSaving = false,
  hasUnsavedChanges = false,
  onAutoSave,
}: LessonEditorProps) {
  const [formData, setFormData] = useState<Partial<Lesson> | null>(null);
  const [localChanges, setLocalChanges] = useState<Partial<Lesson>>({});
  const [showPreview, setShowPreview] = useState(false);

  useEffect(() => {
    if (lesson) {
      setFormData(lesson);
      setLocalChanges({});
    }
  }, [lesson]);

  // Autosave debounced function
  const debouncedAutoSave = useCallback(
    debounce((data: Partial<Lesson>) => {
      if (onAutoSave) {
        onAutoSave(data);
      }
    }, 2000),
    [onAutoSave]
  );

  const handleFieldChange = (
    field: keyof Lesson,
    value: any
  ) => {
    const updated = { ...formData, [field]: value };
    setFormData(updated);

    const changes = { ...localChanges, [field]: value };
    setLocalChanges(changes);

    debouncedAutoSave(changes);
  };

  const handleSave = () => {
    if (lesson && Object.keys(localChanges).length > 0) {
      onUpdate(lesson.id, localChanges);
      setLocalChanges({});
    }
  };

  const embedUrl = formData?.video_url ? getEmbedUrl(formData.video_url) : null;
  const thumbnail = formData?.video_url ? getYoutubeThumbnail(formData.video_url) : null;

  if (!lesson || !formData) {
    return (
      <Card className="h-full flex flex-col items-center justify-center p-8 text-center">
        <FileText className="w-12 h-12 text-gray-300 mb-4" />
        <h3 className="text-lg font-semibold text-gray-600 mb-2">No Lesson Selected</h3>
        <p className="text-gray-500">Select a lesson from the left panel to edit its details.</p>
      </Card>
    );
  }

  return (
    <div className="h-full flex flex-col bg-white">
      {/* Header */}
      <div className="border-b border-gray-200 p-4 flex items-center justify-between">
        <div className="flex-1">
          <h2 className="text-lg font-semibold text-gray-900">Edit Lesson</h2>
          <p className="text-sm text-gray-500">Module: {formData.title}</p>
        </div>
        
        {hasUnsavedChanges && (
          <div className="flex items-center gap-2 text-amber-600">
            <AlertCircle className="w-4 h-4" />
            <span className="text-sm">Unsaved changes</span>
          </div>
        )}

        <Button
          onClick={handleSave}
          disabled={isSaving || Object.keys(localChanges).length === 0}
          className="ml-4"
        >
          <Save className="w-4 h-4 mr-2" />
          {isSaving ? 'Saving...' : 'Save'}
        </Button>
      </div>

      {/* Content */}
      <div className="flex-1 overflow-y-auto p-6">
        <Tabs defaultValue="content" className="w-full">
          <TabsList className="grid w-full grid-cols-3">
            <TabsTrigger value="content">Content</TabsTrigger>
            <TabsTrigger value="video">Video</TabsTrigger>
            <TabsTrigger value="settings">Settings</TabsTrigger>
          </TabsList>

          {/* Content Tab */}
          <TabsContent value="content" className="space-y-6">
            <div>
              <Label htmlFor="title">Lesson Title</Label>
              <Input
                id="title"
                value={formData.title || ''}
                onChange={(e) => handleFieldChange('title', e.target.value)}
                placeholder="Enter lesson title"
                className="mt-2"
              />
            </div>

            <div>
              <Label htmlFor="slug">Slug (Auto-generated)</Label>
              <div className="flex gap-2 mt-2">
                <Input
                  id="slug"
                  value={formData.slug || ''}
                  readOnly
                  className="bg-gray-50"
                />
                <Button
                  variant="outline"
                  onClick={() => {
                    const newSlug = generateSlug(formData.title || '');
                    handleFieldChange('slug', newSlug);
                  }}
                >
                  Regenerate
                </Button>
              </div>
            </div>

            <div>
              <Label htmlFor="description">Description</Label>
              <Textarea
                id="description"
                value={formData.description || ''}
                onChange={(e) => handleFieldChange('description', e.target.value)}
                placeholder="Enter lesson description or content"
                rows={6}
                className="mt-2 font-mono text-sm"
              />
              <p className="text-xs text-gray-500 mt-2">
                Supports Markdown formatting
              </p>
            </div>

            <div>
              <Label htmlFor="duration">Duration (minutes)</Label>
              <div className="flex items-center gap-2 mt-2">
                <Input
                  id="duration"
                  type="number"
                  min="0"
                  value={formData.duration_minutes || 0}
                  onChange={(e) =>
                    handleFieldChange('duration_minutes', parseInt(e.target.value) || 0)
                  }
                  className="w-24"
                />
                <span className="text-sm text-gray-600">
                  {formatDuration(formData.duration_minutes || 0)}
                </span>
              </div>
            </div>
          </TabsContent>

          {/* Video Tab */}
          <TabsContent value="video" className="space-y-6">
            <div>
              <Label htmlFor="video_url">Video URL</Label>
              <Input
                id="video_url"
                value={formData.video_url || ''}
                onChange={(e) => handleFieldChange('video_url', e.target.value)}
                placeholder="https://youtube.com/watch?v=... or https://vimeo.com/..."
                className="mt-2"
              />
              <p className="text-xs text-gray-500 mt-2">
                Supports YouTube and Vimeo URLs
              </p>
            </div>

            {/* Video Preview */}
            {embedUrl && (
              <div className="space-y-4">
                <div>
                  <Label>Preview</Label>
                  <div className="mt-2 bg-black rounded-lg overflow-hidden aspect-video">
                    <iframe
                      src={embedUrl}
                      title="Video preview"
                      className="w-full h-full"
                      allowFullScreen
                      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    />
                  </div>
                </div>

                {thumbnail && (
                  <div>
                    <Label>Thumbnail</Label>
                    <img
                      src={thumbnail}
                      alt="Video thumbnail"
                      className="mt-2 rounded-lg w-full max-w-xs"
                    />
                  </div>
                )}
              </div>
            )}

            {!embedUrl && formData.video_url && (
              <div className="p-4 bg-amber-50 border border-amber-200 rounded-lg flex gap-3">
                <AlertCircle className="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5" />
                <div>
                  <p className="text-sm font-medium text-amber-900">Invalid Video URL</p>
                  <p className="text-xs text-amber-700 mt-1">
                    Please use a valid YouTube or Vimeo URL
                  </p>
                </div>
              </div>
            )}
          </TabsContent>

          {/* Settings Tab */}
          <TabsContent value="settings" className="space-y-6">
            <div className="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
              <div>
                <Label className="text-base">Free Preview</Label>
                <p className="text-sm text-gray-600">
                  Allow students to preview this lesson without enrolling
                </p>
              </div>
              <Switch
                checked={formData.is_free || false}
                onCheckedChange={(checked) => handleFieldChange('is_free', checked)}
              />
            </div>

            <div className="space-y-2 p-4 bg-gray-50 rounded-lg">
              <Label>Metadata</Label>
              <div className="text-xs text-gray-600 space-y-1">
                <p>
                  <span className="font-medium">ID:</span> {lesson.id}
                </p>
                <p className="flex items-center gap-2">
                  <Calendar className="w-3 h-3" />
                  <span className="font-medium">Created:</span>{' '}
                  {new Date(lesson.created_at).toLocaleDateString()}
                </p>
                <p className="flex items-center gap-2">
                  <Calendar className="w-3 h-3" />
                  <span className="font-medium">Updated:</span>{' '}
                  {new Date(lesson.updated_at).toLocaleDateString()}
                </p>
              </div>
            </div>
          </TabsContent>
        </Tabs>
      </div>

      {/* Footer */}
      <div className="border-t border-gray-200 p-4 flex justify-end gap-2">
        <Button variant="outline">
          <Eye className="w-4 h-4 mr-2" />
          Preview
        </Button>
        <Button
          onClick={handleSave}
          disabled={isSaving || Object.keys(localChanges).length === 0}
        >
          <Save className="w-4 h-4 mr-2" />
          {isSaving ? 'Saving...' : 'Save Changes'}
        </Button>
      </div>
    </div>
  );
}
