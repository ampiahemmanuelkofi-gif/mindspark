/**
 * Blog Builder React Query Hooks
 * API integration for blog operations
 */

import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import axios from 'axios';
import { BlogPost, MediaItem, ApiResponse } from '@/lib/blogBuilderTypes';
import { BLOG_BUILDER_CONFIG, API_ENDPOINTS } from '@/lib/blogBuilderConfig';

// Initialize axios instance
const apiClient = axios.create({
  baseURL: BLOG_BUILDER_CONFIG.API.baseURL,
  timeout: BLOG_BUILDER_CONFIG.API.timeout,
});

/**
 * Query: Get single blog post
 */
export function useBlogPost(postId: number) {
  return useQuery({
    queryKey: ['blogPost', postId],
    queryFn: () =>
      apiClient
        .get<ApiResponse<BlogPost>>(API_ENDPOINTS.posts.get(postId))
        .then((res) => res.data.data),
    enabled: !!postId,
    staleTime: BLOG_BUILDER_CONFIG.CACHE.staleTime,
    gcTime: BLOG_BUILDER_CONFIG.CACHE.gcTime,
  });
}

/**
 * Query: List blog posts
 */
export function useBlogPostsList(page = 1) {
  return useQuery({
    queryKey: ['blogPosts', page],
    queryFn: () =>
      apiClient
        .get<ApiResponse<BlogPost[]>>(API_ENDPOINTS.posts.list, {
          params: { page },
        })
        .then((res) => res.data.data),
    staleTime: BLOG_BUILDER_CONFIG.CACHE.staleTime,
    gcTime: BLOG_BUILDER_CONFIG.CACHE.gcTime,
  });
}

/**
 * Mutation: Save blog post as draft
 */
export function useSaveBlogDraft() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (post: Partial<BlogPost>) =>
      apiClient
        .post<ApiResponse<BlogPost>>(API_ENDPOINTS.posts.saveDraft, post)
        .then((res) => res.data.data),
    onSuccess: (data) => {
      queryClient.setQueryData(['blogPost', data.id], data);
      queryClient.invalidateQueries({ queryKey: ['blogPosts'] });
    },
  });
}

/**
 * Mutation: Create blog post
 */
export function useCreateBlogPost() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (post: Omit<BlogPost, 'id'>) =>
      apiClient
        .post<ApiResponse<BlogPost>>(API_ENDPOINTS.posts.create, post)
        .then((res) => res.data.data),
    onSuccess: (data) => {
      queryClient.invalidateQueries({ queryKey: ['blogPosts'] });
      queryClient.setQueryData(['blogPost', data.id], data);
    },
  });
}

/**
 * Mutation: Update blog post
 */
export function useUpdateBlogPost(postId: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (updates: Partial<BlogPost>) =>
      apiClient
        .put<ApiResponse<BlogPost>>(API_ENDPOINTS.posts.update(postId), updates)
        .then((res) => res.data.data),
    onSuccess: (data) => {
      queryClient.setQueryData(['blogPost', postId], data);
      queryClient.invalidateQueries({ queryKey: ['blogPosts'] });
    },
  });
}

/**
 * Mutation: Delete blog post
 */
export function useDeleteBlogPost() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (postId: number) =>
      apiClient
        .delete<ApiResponse<void>>(API_ENDPOINTS.posts.delete(postId))
        .then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['blogPosts'] });
    },
  });
}

/**
 * Mutation: Publish blog post
 */
export function usePublishBlogPost(postId: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: () =>
      apiClient
        .post<ApiResponse<BlogPost>>(API_ENDPOINTS.posts.publish(postId))
        .then((res) => res.data.data),
    onSuccess: (data) => {
      queryClient.setQueryData(['blogPost', postId], data);
      queryClient.invalidateQueries({ queryKey: ['blogPosts'] });
    },
  });
}

/**
 * Mutation: Schedule blog post
 */
export function useScheduleBlogPost(postId: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: ({ scheduledAt }: { scheduledAt: string }) =>
      apiClient
        .post<ApiResponse<BlogPost>>(API_ENDPOINTS.posts.schedule(postId), {
          scheduled_at: scheduledAt,
        })
        .then((res) => res.data.data),
    onSuccess: (data) => {
      queryClient.setQueryData(['blogPost', postId], data);
      queryClient.invalidateQueries({ queryKey: ['blogPosts'] });
    },
  });
}

/**
 * Query: Get media library items
 */
export function useMediaLibrary(page = 1, search = '') {
  return useQuery({
    queryKey: ['mediaLibrary', page, search],
    queryFn: () =>
      apiClient
        .get<ApiResponse<MediaItem[]>>(API_ENDPOINTS.media.list, {
          params: { page, search },
        })
        .then((res) => res.data.data),
    staleTime: BLOG_BUILDER_CONFIG.CACHE.staleTime,
    gcTime: BLOG_BUILDER_CONFIG.CACHE.gcTime,
  });
}

/**
 * Mutation: Upload media file
 */
export function useUploadMedia() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (file: File) => {
      const formData = new FormData();
      formData.append('file', file);

      return apiClient
        .post<ApiResponse<MediaItem>>(API_ENDPOINTS.media.upload, formData, {
          headers: {
            'Content-Type': 'multipart/form-data',
          },
        })
        .then((res) => res.data.data);
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['mediaLibrary'] });
    },
  });
}

/**
 * Mutation: Delete media file
 */
export function useDeleteMedia() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (mediaId: number) =>
      apiClient
        .delete<ApiResponse<void>>(API_ENDPOINTS.media.delete(mediaId))
        .then((res) => res.data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['mediaLibrary'] });
    },
  });
}

/**
 * Query: Get categories
 */
export function useCategories() {
  return useQuery({
    queryKey: ['categories'],
    queryFn: () =>
      apiClient
        .get<ApiResponse<string[]>>(API_ENDPOINTS.categories.list)
        .then((res) => res.data.data),
    staleTime: BLOG_BUILDER_CONFIG.CACHE.staleTime,
    gcTime: BLOG_BUILDER_CONFIG.CACHE.gcTime,
  });
}
