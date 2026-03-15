'use client';

import React from 'react';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { VideoSection } from '@/lib/blogBuilderTypes';
import { detectVideoPlatform, getEmbedUrl, getYoutubeThumbnail } from '@/lib/blogBuilderUtils';
import { AlertCircle } from 'lucide-react';

interface VideoSectionEditorProps {
  section: VideoSection;
  onUpdate: (updates: Partial<VideoSection>) => void;
}

export function VideoSectionEditor({ section, onUpdate }: VideoSectionEditorProps) {
  const handleUrlChange = (url: string) => {
    const platform = detectVideoPlatform(url);
    if (platform) {
      onUpdate({ url, platform });
    } else {
      onUpdate({ url });
    }
  };

  const embedUrl = section.url && section.platform ? getEmbedUrl(section.url, section.platform) : '';
  const isValidUrl = embedUrl && section.platform;

  return (
    <div className="space-y-4">
      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">
          Video URL *
        </label>
        <Input
          value={section.url}
          onChange={(e) => handleUrlChange(e.target.value)}
          placeholder="Paste YouTube or Vimeo link..."
          className={isValidUrl ? '' : section.url ? 'border-red-300' : ''}
        />
        <p className="text-xs text-gray-500 mt-1">
          Supported: YouTube, Vimeo
        </p>
        {section.url && !isValidUrl && (
          <div className="flex items-center gap-2 mt-2 p-2 bg-red-50 border border-red-200 rounded text-red-700 text-sm">
            <AlertCircle size={16} />
            Invalid video URL. Please check and try again.
          </div>
        )}
      </div>

      {isValidUrl && (
        <>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">
              Platform
            </label>
            <Select
              value={section.platform}
              onValueChange={(value: any) => onUpdate({ platform: value })}
            >
              <SelectTrigger>
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="youtube">YouTube</SelectItem>
                <SelectItem value="vimeo">Vimeo</SelectItem>
              </SelectContent>
            </Select>
          </div>

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">
              Title (Optional)
            </label>
            <Input
              value={section.title || ''}
              onChange={(e) => onUpdate({ title: e.target.value })}
              placeholder="Video title..."
            />
          </div>

          {/* Video Preview */}
          <div className="mt-4">
            <label className="block text-sm font-medium text-gray-700 mb-2">
              Preview
            </label>
            <div className="relative w-full pt-[56.25%] bg-gray-100 rounded overflow-hidden">
              <iframe
                src={embedUrl}
                title={section.title || 'Video preview'}
                className="absolute top-0 left-0 w-full h-full"
                allowFullScreen
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              />
            </div>
          </div>
        </>
      )}
    </div>
  );
}
