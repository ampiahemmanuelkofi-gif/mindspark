'use client';

import React, { useState, useCallback, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  DndContext,
  closestCenter,
  KeyboardSensor,
  PointerSensor,
  useSensor,
  useSensors,
} from '@dnd-kit/core';
import { SortableContext, verticalListSortingStrategy, arrayMove } from '@dnd-kit/sortable';
import { Eye, Save, Send, Clock } from 'lucide-react';

import { BlogPost, Section, SectionType, AutoSaveState } from '@/lib/blogBuilderTypes';
import {
  generateSlug,
  createEmptySection,
  reorderSections,
  updateSection,
  deleteSection,
  duplicateSection,
  debounce,
} from '@/lib/blogBuilderUtils';
import { BLOG_BUILDER_CONFIG } from '@/lib/blogBuilderConfig';

import { SectionCard } from './SectionCard';
import { SectionRenderer } from './SectionRenderer';
import { AddSectionMenu } from './AddSectionMenu';
import { PostSettingsSidebar } from './PostSettingsSidebar';
import { AutoSaveIndicator } from './AutoSaveIndicator';

interface BlogBuilderProps {
  initialPost?: BlogPost;
  onPublish?: (post: BlogPost) => Promise<void>;
  onSaveDraft?: (post: BlogPost) => Promise<void>;
}

export function BlogBuilder({ initialPost, onPublish, onSaveDraft }: BlogBuilderProps) {
  // State
  const [post, setPost] = useState<BlogPost>(
    initialPost || {
      title: '',
      slug: '',
      sections: [],
      category: 'Blog',
      status: 'draft',
      featured_image: '',
      meta_title: '',
      meta_description: '',
      author: '',
    }
  );

  const [selectedSectionId, setSelectedSectionId] = useState<string | null>(null);
  const [isCollapsed, setIsCollapsed] = useState<Record<string, boolean>>({});
  const [autoSaveState, setAutoSaveState] = useState<AutoSaveState>({
    status: 'idle',
    lastSaved: null,
  });
  const [isPreviewMode, setIsPreviewMode] = useState(false);

  // Sensors for drag and drop
  const sensors = useSensors(
    useSensor(PointerSensor, { distance: BLOG_BUILDER_CONFIG.DRAG_DROP.distance }),
    useSensor(KeyboardSensor)
  );

  // Auto-save functionality
  const autoSave = useCallback(
    debounce(async (postToSave: BlogPost) => {
      if (!onSaveDraft) return;

      try {
        setAutoSaveState({ status: 'saving', lastSaved: null });
        await onSaveDraft(postToSave);
        setAutoSaveState({
          status: 'saved',
          lastSaved: new Date(),
        });

        // Clear "saved" status after 2 seconds
        setTimeout(() => {
          setAutoSaveState({ status: 'idle', lastSaved: new Date() });
        }, 2000);
      } catch (error) {
        setAutoSaveState({
          status: 'error',
          lastSaved: null,
          error: error instanceof Error ? error.message : 'Save failed',
        });
      }
    }, BLOG_BUILDER_CONFIG.AUTOSAVE.debounce),
    [onSaveDraft]
  );

  // Trigger auto-save when post changes
  useEffect(() => {
    if (BLOG_BUILDER_CONFIG.AUTOSAVE.enabled) {
      autoSave(post);
    }
  }, [post, autoSave]);

  // Handlers
  const handleTitleChange = (title: string) => {
    setPost((prev) => ({
      ...prev,
      title,
      slug: generateSlug(title),
    }));
  };

  const handleSlugChange = (slug: string) => {
    setPost((prev) => ({
      ...prev,
      slug,
    }));
  };

  const handleAddSection = (type: SectionType) => {
    const newSection = createEmptySection(type);
    setPost((prev) => ({
      ...prev,
      sections: [...prev.sections, newSection],
    }));
    setSelectedSectionId(newSection.id);
  };

  const handleUpdateSection = (sectionId: string, updates: Partial<Section>) => {
    setPost((prev) => ({
      ...prev,
      sections: updateSection(prev.sections, sectionId, updates),
    }));
  };

  const handleDeleteSection = (sectionId: string) => {
    setPost((prev) => ({
      ...prev,
      sections: deleteSection(prev.sections, sectionId),
    }));
    if (selectedSectionId === sectionId) {
      setSelectedSectionId(null);
    }
  };

  const handleDuplicateSection = (sectionId: string) => {
    setPost((prev) => ({
      ...prev,
      sections: duplicateSection(prev.sections, sectionId),
    }));
  };

  const handleDragEnd = (event: any) => {
    const { active, over } = event;

    if (active.id !== over.id) {
      const oldIndex = post.sections.findIndex((s) => s.id === active.id);
      const newIndex = post.sections.findIndex((s) => s.id === over.id);

      setPost((prev) => ({
        ...prev,
        sections: arrayMove(prev.sections, oldIndex, newIndex),
      }));
    }
  };

  const handlePublish = async () => {
    if (!onPublish) return;

    try {
      await onPublish({
        ...post,
        status: 'published',
        published_at: new Date().toISOString(),
      });
    } catch (error) {
      alert(error instanceof Error ? error.message : 'Failed to publish');
    }
  };

  const handleSchedule = () => {
    // TODO: Show date picker
    alert('Schedule feature coming soon');
  };

  // UI
  if (isPreviewMode) {
    return (
      <div className="flex flex-col min-h-screen bg-gray-50">
        {/* Preview Header */}
        <div className="sticky top-0 z-40 bg-white border-b px-6 py-4">
          <div className="flex items-center justify-between">
            <h1 className="text-2xl font-bold">{post.title}</h1>
            <Button
              variant="outline"
              onClick={() => setIsPreviewMode(false)}
            >
              Back to Editor
            </Button>
          </div>
        </div>

        {/* Preview Content */}
        <div className="flex-1 overflow-y-auto">
          <div className="max-w-3xl mx-auto py-12 px-6">
            {post.featured_image && (
              <img
                src={post.featured_image}
                alt={post.title}
                className="w-full h-96 object-cover rounded-lg mb-8"
              />
            )}

            <div className="prose prose-lg max-w-none">
              <h1>{post.title}</h1>

              {post.sections.map((section) => {
                // Render preview of each section
                if (section.type === 'text') {
                  return (
                    <div key={section.id} dangerouslySetInnerHTML={{ __html: section.content }} />
                  );
                }
                if (section.type === 'heading') {
                  const Tag = `h${section.level}` as const;
                  return (
                    <Tag key={section.id}>{section.content}</Tag>
                  );
                }
                if (section.type === 'image') {
                  return (
                    <div key={section.id} className={`text-${section.alignment}`}>
                      <img
                        src={section.url}
                        alt={section.alt}
                        className="rounded-lg"
                      />
                      {section.caption && (
                        <p className="text-sm text-gray-600 mt-2">{section.caption}</p>
                      )}
                    </div>
                  );
                }
                // Add other section type previews...
                return null;
              })}
            </div>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="flex flex-col min-h-screen bg-gray-50">
      {/* Top Action Bar */}
      <div className="sticky top-0 z-40 bg-white border-b">
        <div className="px-6 py-4 flex items-center justify-between">
          <h1 className="text-xl font-bold text-gray-900">Blog Editor</h1>

          <div className="flex items-center gap-4">
            {/* Auto-save Status */}
            <AutoSaveIndicator state={autoSaveState} />

            {/* Action Buttons */}
            <div className="flex items-center gap-2">
              <Button
                variant="outline"
                size="sm"
                onClick={() => setIsPreviewMode(true)}
                title="Preview how the post will look"
              >
                <Eye size={18} className="mr-2" />
                Preview
              </Button>

              <Button
                variant="outline"
                size="sm"
                onClick={() => onSaveDraft?.(post)}
                title="Save as draft"
              >
                <Save size={18} className="mr-2" />
                Save Draft
              </Button>

              <Button
                size="sm"
                onClick={handlePublish}
                disabled={post.sections.length === 0}
                title="Publish immediately"
              >
                <Send size={18} className="mr-2" />
                Publish
              </Button>

              <Button
                variant="outline"
                size="sm"
                onClick={handleSchedule}
                title="Schedule for later"
              >
                <Clock size={18} className="mr-2" />
                Schedule
              </Button>
            </div>
          </div>
        </div>
      </div>

      {/* Editor Area */}
      <div className="flex flex-1 overflow-hidden">
        {/* Main Content Area */}
        <div className="flex-1 overflow-y-auto">
          <div className="max-w-2xl mx-auto py-8 px-6">
            {/* Title Input */}
            <div className="mb-8">
              <Input
                value={post.title}
                onChange={(e) => handleTitleChange(e.target.value)}
                placeholder="Write your blog title here..."
                className="text-4xl font-bold border-0 focus-visible:ring-0 p-0 mb-2"
              />

              <Input
                value={post.slug}
                onChange={(e) => handleSlugChange(e.target.value)}
                placeholder="slug-url-here"
                className="text-sm text-gray-500 border-0 focus-visible:ring-0 p-0"
              />
            </div>

            {/* Content Sections */}
            {post.sections.length > 0 ? (
              <DndContext
                sensors={sensors}
                collisionDetection={closestCenter}
                onDragEnd={handleDragEnd}
              >
                <SortableContext
                  items={post.sections.map((s) => s.id)}
                  strategy={verticalListSortingStrategy}
                >
                  <div className="space-y-4">
                    {post.sections.map((section) => (
                      <SectionCard
                        key={section.id}
                        section={section}
                        isSelected={selectedSectionId === section.id}
                        onSelect={() => setSelectedSectionId(section.id)}
                        onUpdate={(updates) => handleUpdateSection(section.id, updates)}
                        onDelete={() => handleDeleteSection(section.id)}
                        onDuplicate={() => handleDuplicateSection(section.id)}
                        isCollapsed={isCollapsed[section.id]}
                        onCollapse={(collapsed) =>
                          setIsCollapsed((prev) => ({
                            ...prev,
                            [section.id]: collapsed,
                          }))
                        }
                      >
                        <SectionRenderer
                          section={section}
                          onUpdate={(updates) => handleUpdateSection(section.id, updates)}
                        />
                      </SectionCard>
                    ))}
                  </div>
                </SortableContext>
              </DndContext>
            ) : (
              <div className="text-center py-12">
                <p className="text-gray-500 mb-4">No content sections yet. Add one to get started!</p>
              </div>
            )}

            {/* Add Section Button */}
            <div className="mt-8">
              <AddSectionMenu onAddSection={handleAddSection} />
            </div>
          </div>
        </div>

        {/* Sidebar */}
        <div className="hidden lg:block w-80 bg-white border-l overflow-y-auto">
          <PostSettingsSidebar post={post} onUpdate={(updates) => setPost({ ...post, ...updates })} />
        </div>
      </div>
    </div>
  );
}
