'use client';

import React from 'react';
import { Course, CourseStats } from '@/lib/types';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import {
  ArrowLeft,
  Save,
  Eye,
  Globe,
  Lock,
  BarChart3,
  Users,
  Clock,
  BookOpen,
  CheckCircle2,
} from 'lucide-react';

interface CourseHeaderProps {
  course: Course;
  stats: CourseStats;
  onSave: () => void;
  onPublish: () => void;
  onPreview: () => void;
  onBack: () => void;
  isSaving?: boolean;
  isPublishing?: boolean;
}

export default function CourseHeader({
  course,
  stats,
  onSave,
  onPublish,
  onPreview,
  onBack,
  isSaving,
  isPublishing,
}: CourseHeaderProps) {
  const isPublished = course.status === 'published';
  const estimatedHours = Math.ceil(stats.estimated_duration / 60);

  return (
    <div className="border-b border-gray-200 bg-white sticky top-0 z-10">
      <div className="max-w-7xl mx-auto px-6 py-4">
        {/* Top Row - Navigation */}
        <div className="flex items-center justify-between mb-4">
          <div className="flex items-center gap-4">
            <Button
              variant="outline"
              size="sm"
              onClick={onBack}
            >
              <ArrowLeft className="w-4 h-4 mr-2" />
              Back
            </Button>
            <div>
              <h1 className="text-2xl font-bold text-gray-900">{course.title}</h1>
              <p className="text-sm text-gray-600">ID: {course.id}</p>
            </div>
          </div>

          <div className="flex items-center gap-2">
            <Badge
              variant={isPublished ? 'default' : 'secondary'}
              className="rounded-full"
            >
              {isPublished ? (
                <>
                  <Globe className="w-3 h-3 mr-1" />
                  Published
                </>
              ) : (
                <>
                  <Lock className="w-3 h-3 mr-1" />
                  Draft
                </>
              )}
            </Badge>
          </div>
        </div>

        {/* Middle Row - Course Stats */}
        <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
          <Card className="p-3">
            <div className="flex items-center gap-3">
              <BookOpen className="w-5 h-5 text-blue-600" />
              <div>
                <p className="text-xs text-gray-600">Modules</p>
                <p className="text-lg font-semibold">{stats.total_modules}</p>
              </div>
            </div>
          </Card>

          <Card className="p-3">
            <div className="flex items-center gap-3">
              <BarChart3 className="w-5 h-5 text-green-600" />
              <div>
                <p className="text-xs text-gray-600">Lessons</p>
                <p className="text-lg font-semibold">{stats.total_lessons}</p>
              </div>
            </div>
          </Card>

          <Card className="p-3">
            <div className="flex items-center gap-3">
              <Clock className="w-5 h-5 text-purple-600" />
              <div>
                <p className="text-xs text-gray-600">Duration</p>
                <p className="text-lg font-semibold">{estimatedHours}h</p>
              </div>
            </div>
          </Card>

          <Card className="p-3">
            <div className="flex items-center gap-3">
              <Users className="w-5 h-5 text-orange-600" />
              <div>
                <p className="text-xs text-gray-600">Students</p>
                <p className="text-lg font-semibold">{course.students_count}</p>
              </div>
            </div>
          </Card>
        </div>

        {/* Bottom Row - Actions */}
        <div className="flex items-center justify-end gap-2">
          <Button
            variant="outline"
            onClick={onPreview}
          >
            <Eye className="w-4 h-4 mr-2" />
            Preview
          </Button>

          <Button
            variant="outline"
            onClick={onSave}
            disabled={isSaving}
          >
            <Save className="w-4 h-4 mr-2" />
            {isSaving ? 'Saving...' : 'Save Draft'}
          </Button>

          <Button
            onClick={onPublish}
            disabled={isPublishing || stats.total_lessons === 0}
            className={isPublished ? 'bg-gray-600' : 'bg-green-600 hover:bg-green-700'}
          >
            <CheckCircle2 className="w-4 h-4 mr-2" />
            {isPublishing ? 'Publishing...' : isPublished ? 'Published' : 'Publish Course'}
          </Button>
        </div>
      </div>

      {/* Warning Alert */}
      {stats.total_lessons === 0 && (
        <div className="bg-amber-50 border-t border-amber-200 px-6 py-2 text-sm text-amber-800">
          <span className="font-medium">⚠️ Course is empty:</span> Add at least one lesson before
          publishing.
        </div>
      )}
    </div>
  );
}
