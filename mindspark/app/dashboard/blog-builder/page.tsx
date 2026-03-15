'use client';

import React from 'react';
import { BlogBuilder } from '@/components/blog-builder';
import { useSaveBlogDraft, useCreateBlogPost } from '@/hooks/useBlogBuilder';
import { BlogPost } from '@/lib/blogBuilderTypes';

export default function NewBlogPage() {
  const saveDraftMutation = useSaveBlogDraft();
  const createMutation = useCreateBlogPost();

  const handleSaveDraft = async (post: BlogPost) => {
    try {
      if (post.id) {
        await saveDraftMutation.mutateAsync(post);
      } else {
        await createMutation.mutateAsync(post);
      }
    } catch (error) {
      console.error('Failed to save draft:', error);
      throw error;
    }
  };

  const handlePublish = async (post: BlogPost) => {
    try {
      if (post.id) {
        await saveDraftMutation.mutateAsync({
          ...post,
          status: 'published',
        });
      } else {
        await createMutation.mutateAsync({
          ...post,
          status: 'published',
        });
      }
    } catch (error) {
      console.error('Failed to publish:', error);
      throw error;
    }
  };

  return (
    <BlogBuilder
      onSaveDraft={handleSaveDraft}
      onPublish={handlePublish}
    />
  );
}
