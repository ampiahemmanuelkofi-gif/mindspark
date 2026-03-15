'use client';

import React from 'react';
import { Section } from '@/lib/blogBuilderTypes';
import { TextSectionEditor } from './TextSectionEditor';
import { HeadingSectionEditor } from './HeadingSectionEditor';
import { ImageSectionEditor } from './ImageSectionEditor';
import { GallerySectionEditor } from './GallerySectionEditor';
import { QuoteSectionEditor } from './QuoteSectionEditor';
import { ListSectionEditor } from './ListSectionEditor';
import { VideoSectionEditor } from './VideoSectionEditor';
import { CalloutSectionEditor } from './CalloutSectionEditor';
import { DividerSectionEditor } from './DividerSectionEditor';

interface SectionRendererProps {
  section: Section;
  onUpdate: (updates: Partial<Section>) => void;
}

export function SectionRenderer({ section, onUpdate }: SectionRendererProps) {
  switch (section.type) {
    case 'text':
      return <TextSectionEditor section={section} onUpdate={onUpdate} />;

    case 'heading':
      return <HeadingSectionEditor section={section} onUpdate={onUpdate} />;

    case 'image':
      return <ImageSectionEditor section={section} onUpdate={onUpdate} />;

    case 'gallery':
      return <GallerySectionEditor section={section} onUpdate={onUpdate} />;

    case 'quote':
      return <QuoteSectionEditor section={section} onUpdate={onUpdate} />;

    case 'bullet-list':
    case 'numbered-list':
      return <ListSectionEditor section={section} onUpdate={onUpdate} />;

    case 'video':
      return <VideoSectionEditor section={section} onUpdate={onUpdate} />;

    case 'callout':
      return <CalloutSectionEditor section={section} onUpdate={onUpdate} />;

    case 'divider':
      return <DividerSectionEditor section={section} onUpdate={onUpdate} />;

    default:
      return (
        <div className="p-4 text-gray-500">
          Unknown section type: {(section as any).type}
        </div>
      );
  }
}
