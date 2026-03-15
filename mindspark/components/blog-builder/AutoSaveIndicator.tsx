'use client';

import React from 'react';
import { Check, AlertCircle, Loader } from 'lucide-react';
import { AutoSaveState } from '@/lib/blogBuilderTypes';

interface AutoSaveIndicatorProps {
  state: AutoSaveState;
}

export function AutoSaveIndicator({ state }: AutoSaveIndicatorProps) {
  const getContent = () => {
    switch (state.status) {
      case 'saving':
        return {
          icon: <Loader size={16} className="animate-spin" />,
          text: 'Saving...',
          color: 'text-blue-600',
        };

      case 'saved':
        return {
          icon: <Check size={16} />,
          text: 'Saved',
          color: 'text-green-600',
        };

      case 'error':
        return {
          icon: <AlertCircle size={16} />,
          text: state.error || 'Save failed',
          color: 'text-red-600',
        };

      case 'idle':
      default:
        return {
          icon: null,
          text: '',
          color: 'text-gray-600',
        };
    }
  };

  const content = getContent();

  if (!content.icon && !content.text) {
    return null;
  }

  return (
    <div className={`flex items-center gap-2 text-sm font-medium ${content.color}`}>
      {content.icon}
      {content.text && <span>{content.text}</span>}
    </div>
  );
}
