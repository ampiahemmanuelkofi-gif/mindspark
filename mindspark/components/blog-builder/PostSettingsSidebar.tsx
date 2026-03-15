'use client';

import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { ChevronDown } from 'lucide-react';
import { BlogPost, PostCategory, PostStatus } from '@/lib/blogBuilderTypes';
import { BLOG_BUILDER_CONFIG } from '@/lib/blogBuilderConfig';

interface PostSettingsSidebarProps {
  post: BlogPost;
  onUpdate: (updates: Partial<BlogPost>) => void;
}

export function PostSettingsSidebar({ post, onUpdate }: PostSettingsSidebarProps) {
  const [expandedSections, setExpandedSections] = useState({
    featured: true,
    category: true,
    status: true,
    seo: false,
  });

  const toggleSection = (section: keyof typeof expandedSections) => {
    setExpandedSections((prev) => ({
      ...prev,
      [section]: !prev[section],
    }));
  };

  return (
    <div className="h-full overflow-y-auto border-l bg-white">
      <div className="space-y-6 p-4">
        {/* Featured Image */}
        <div className="border rounded-lg">
          <button
            onClick={() => toggleSection('featured')}
            className="w-full flex items-center justify-between p-3 hover:bg-gray-50"
          >
            <h3 className="font-semibold text-gray-900">Featured Image</h3>
            <ChevronDown
              size={18}
              className={`transition-transform ${expandedSections.featured ? '' : '-rotate-90'}`}
            />
          </button>

          {expandedSections.featured && (
            <div className="border-t p-3 space-y-3">
              {post.featured_image ? (
                <div className="relative">
                  <img
                    src={post.featured_image}
                    alt="Featured"
                    className="w-full rounded border"
                  />
                  <Button
                    size="sm"
                    variant="destructive"
                    className="mt-2 w-full"
                    onClick={() => onUpdate({ featured_image: '' })}
                  >
                    Remove
                  </Button>
                </div>
              ) : (
                <label>
                  <Button type="button" variant="outline" className="w-full" asChild>
                    <span>Upload Image</span>
                  </Button>
                  <input
                    type="file"
                    accept="image/*"
                    onChange={(e) => {
                      const file = e.target.files?.[0];
                      if (file) {
                        const url = URL.createObjectURL(file);
                        onUpdate({ featured_image: url });
                      }
                    }}
                    className="hidden"
                  />
                </label>
              )}
            </div>
          )}
        </div>

        {/* Category */}
        <div className="border rounded-lg">
          <button
            onClick={() => toggleSection('category')}
            className="w-full flex items-center justify-between p-3 hover:bg-gray-50"
          >
            <h3 className="font-semibold text-gray-900">Category</h3>
            <ChevronDown
              size={18}
              className={`transition-transform ${expandedSections.category ? '' : '-rotate-90'}`}
            />
          </button>

          {expandedSections.category && (
            <div className="border-t p-3">
              <Select
                value={post.category}
                onValueChange={(value) => onUpdate({ category: value as PostCategory })}
              >
                <SelectTrigger>
                  <SelectValue />
                </SelectTrigger>
                <SelectContent>
                  {BLOG_BUILDER_CONFIG.CATEGORIES.map((cat) => (
                    <SelectItem key={cat} value={cat}>
                      {cat}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>
          )}
        </div>

        {/* Status & Publishing */}
        <div className="border rounded-lg">
          <button
            onClick={() => toggleSection('status')}
            className="w-full flex items-center justify-between p-3 hover:bg-gray-50"
          >
            <h3 className="font-semibold text-gray-900">Status</h3>
            <ChevronDown
              size={18}
              className={`transition-transform ${expandedSections.status ? '' : '-rotate-90'}`}
            />
          </button>

          {expandedSections.status && (
            <div className="border-t p-3 space-y-3">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">
                  Status
                </label>
                <Select
                  value={post.status}
                  onValueChange={(value) => onUpdate({ status: value as PostStatus })}
                >
                  <SelectTrigger>
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="draft">Draft</SelectItem>
                    <SelectItem value="published">Published</SelectItem>
                    <SelectItem value="scheduled">Scheduled</SelectItem>
                  </SelectContent>
                </Select>
              </div>

              {post.status === 'scheduled' && (
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">
                    Schedule Date
                  </label>
                  <Input
                    type="datetime-local"
                    value={post.scheduled_at || ''}
                    onChange={(e) => onUpdate({ scheduled_at: e.target.value })}
                  />
                </div>
              )}

              {post.status === 'published' && post.published_at && (
                <div className="text-sm text-gray-600">
                  <strong>Published:</strong>{' '}
                  {new Date(post.published_at).toLocaleString()}
                </div>
              )}
            </div>
          )}
        </div>

        {/* SEO Settings */}
        <div className="border rounded-lg">
          <button
            onClick={() => toggleSection('seo')}
            className="w-full flex items-center justify-between p-3 hover:bg-gray-50"
          >
            <h3 className="font-semibold text-gray-900">SEO Settings</h3>
            <ChevronDown
              size={18}
              className={`transition-transform ${expandedSections.seo ? '' : '-rotate-90'}`}
            />
          </button>

          {expandedSections.seo && (
            <div className="border-t p-3 space-y-3">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">
                  Meta Title
                </label>
                <Input
                  value={post.meta_title || ''}
                  onChange={(e) => onUpdate({ meta_title: e.target.value })}
                  placeholder="Page title for search engines"
                  maxLength={60}
                />
                <p className="text-xs text-gray-500 mt-1">
                  {post.meta_title?.length || 0}/60 characters
                </p>
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">
                  Meta Description
                </label>
                <Textarea
                  value={post.meta_description || ''}
                  onChange={(e) => onUpdate({ meta_description: e.target.value })}
                  placeholder="Summary for search engines"
                  maxLength={160}
                  rows={3}
                />
                <p className="text-xs text-gray-500 mt-1">
                  {post.meta_description?.length || 0}/160 characters
                </p>
              </div>
            </div>
          )}
        </div>

        {/* Author */}
        <div className="border rounded-lg p-3">
          <label className="block text-sm font-medium text-gray-700 mb-1">
            Author
          </label>
          <Input
            value={post.author || ''}
            onChange={(e) => onUpdate({ author: e.target.value })}
            placeholder="Author name"
          />
        </div>
      </div>
    </div>
  );
}
