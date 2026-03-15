import React from 'react';
import { CourseBuilder } from '@/components/course-builder';
import { Metadata } from 'next';

export const metadata: Metadata = {
  title: 'Course Builder | MindSpark',
  description: 'Create and manage course structure with drag-and-drop interface',
};

interface CourseBuilderPageProps {
  params: {
    courseId: string;
  };
}

export default function CourseBuilderPage({ params }: CourseBuilderPageProps) {
  const courseId = parseInt(params.courseId, 10);

  if (isNaN(courseId)) {
    return (
      <div className="h-screen flex items-center justify-center">
        <div className="text-center">
          <h1 className="text-3xl font-bold text-gray-900 mb-2">Invalid Course ID</h1>
          <p className="text-gray-600">Please provide a valid course ID in the URL.</p>
        </div>
      </div>
    );
  }

  return (
    <div className="h-screen overflow-hidden">
      <CourseBuilder
        courseId={courseId}
        onBack={() => window.history.back()}
      />
    </div>
  );
}
