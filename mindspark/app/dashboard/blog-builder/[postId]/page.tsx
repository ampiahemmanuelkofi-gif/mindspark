'use client';

import React from 'react';
import { BlogBuilder } from '@/components/blog-builder';
import { useSaveBlogDraft, usePublishBlogPost } from '@/hooks/useBlogBuilder';
import { BlogPost } from '@/lib/blogBuilderTypes';

interface BlogBuilderPageProps {
  params: {
    postId?: string;
  };
}

export default function BlogBuilderPage({ params }: BlogBuilderPageProps) {
  const postId = params.postId ? parseInt(params.postId) : undefined;

  // Mutations for saving and publishing
  const saveDraftMutation = useSaveBlogDraft();
  const publishMutation = usePublishBlogPost();

  const handleSaveDraft = async (post: BlogPost) => {
    try {
      await saveDraftMutation.mutateAsync(post);
    } catch (error) {
      console.error('Failed to save draft:', error);
      throw error;
    }
  };

  const handlePublish = async (post: BlogPost) => {
    try {
      if (post.id) {
        await publishMutation.mutateAsync();
      } else {
        // Create and publish in one step
        await saveDraftMutation.mutateAsync({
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
