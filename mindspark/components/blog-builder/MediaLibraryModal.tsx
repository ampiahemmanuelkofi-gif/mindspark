'use client';

import React, { useState } from 'react';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Upload, X, CheckCircle2 } from 'lucide-react';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';

interface MediaLibraryModalProps {
  isOpen: boolean;
  onClose: () => void;
  onSelect: (items: any[]) => void;
  multiple?: boolean;
}

export function MediaLibraryModal({
  isOpen,
  onClose,
  onSelect,
  multiple = false,
}: MediaLibraryModalProps) {
  const [selectedItems, setSelectedItems] = useState<Set<string>>(new Set());
  const [searchQuery, setSearchQuery] = useState('');
  const [uploadedFiles, setUploadedFiles] = useState<any[]>([]);

  // Mock media library data - replace with API call
  const mockMediaItems = [
    { id: '1', url: 'https://images.unsplash.com/photo-1633356122544-f134324ef6db?w=200&h=200&fit=crop', filename: 'design-1.jpg' },
    { id: '2', url: 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=200&h=200&fit=crop', filename: 'workspace.jpg' },
    { id: '3', url: 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=200&h=200&fit=crop', filename: 'team.jpg' },
    { id: '4', url: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=200&h=200&fit=crop', filename: 'office.jpg' },
  ];

  const allItems = [...uploadedFiles, ...mockMediaItems];
  const filteredItems = allItems.filter((item) =>
    item.filename.toLowerCase().includes(searchQuery.toLowerCase())
  );

  const handleFileUpload = (event: React.ChangeEvent<HTMLInputElement>) => {
    const files = event.target.files;
    if (files) {
      const newItems = Array.from(files).map((file, index) => ({
        id: `uploaded-${Date.now()}-${index}`,
        url: URL.createObjectURL(file),
        filename: file.name,
      }));
      setUploadedFiles([...uploadedFiles, ...newItems]);
    }
  };

  const toggleSelection = (id: string) => {
    const newSelected = new Set(selectedItems);
    if (newSelected.has(id)) {
      newSelected.delete(id);
    } else if (multiple) {
      newSelected.add(id);
    } else {
      newSelected.clear();
      newSelected.add(id);
    }
    setSelectedItems(newSelected);
  };

  const handleSelect = () => {
    const selected = Array.from(selectedItems)
      .map((id) => allItems.find((item) => item.id === id))
      .filter(Boolean);
    onSelect(selected);
  };

  return (
    <Dialog open={isOpen} onOpenChange={onClose}>
      <DialogContent className="max-w-4xl max-h-[80vh]">
        <DialogHeader>
          <DialogTitle>Media Library</DialogTitle>
        </DialogHeader>

        <Tabs defaultValue="library" className="w-full">
          <TabsList>
            <TabsTrigger value="library">Library</TabsTrigger>
            <TabsTrigger value="upload">Upload</TabsTrigger>
          </TabsList>

          <TabsContent value="library" className="space-y-4">
            <Input
              placeholder="Search images..."
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
            />

            {filteredItems.length > 0 ? (
              <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-[45vh] overflow-y-auto">
                {filteredItems.map((item) => (
                  <div
                    key={item.id}
                    onClick={() => toggleSelection(item.id)}
                    className={`relative group cursor-pointer rounded-lg overflow-hidden transition-all ${
                      selectedItems.has(item.id)
                        ? 'ring-2 ring-blue-500 bg-blue-50'
                        : 'hover:shadow-lg'
                    }`}
                  >
                    <img
                      src={item.url}
                      alt={item.filename}
                      className="w-full h-32 object-cover"
                    />

                    {selectedItems.has(item.id) && (
                      <div className="absolute inset-0 bg-blue-500/10 flex items-center justify-center">
                        <CheckCircle2 size={32} className="text-blue-500" />
                      </div>
                    )}

                    <div className="absolute inset-0 bg-black/0 group-hover:bg-black/30 transition-colors" />

                    <p className="absolute bottom-0 left-0 right-0 p-2 bg-gradient-to-t from-black/60 to-transparent text-white text-xs truncate">
                      {item.filename}
                    </p>
                  </div>
                ))}
              </div>
            ) : (
              <div className="text-center py-8 text-gray-500">
                <p>No images found. Try uploading some.</p>
              </div>
            )}
          </TabsContent>

          <TabsContent value="upload" className="space-y-4">
            <div className="border-2 border-dashed rounded-lg p-8">
              <div className="text-center">
                <Upload size={48} className="mx-auto mb-4 text-gray-400" />
                <p className="text-gray-600 mb-4">Drag and drop images here, or click to select</p>

                <label>
                  <Button type="button" variant="outline" asChild>
                    <span>Select Images</span>
                  </Button>
                  <input
                    type="file"
                    accept="image/*"
                    multiple
                    onChange={handleFileUpload}
                    className="hidden"
                  />
                </label>
              </div>
            </div>

            {uploadedFiles.length > 0 && (
              <div>
                <h4 className="font-medium mb-3">Uploaded Images ({uploadedFiles.length})</h4>
                <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                  {uploadedFiles.map((file) => (
                    <div
                      key={file.id}
                      className={`relative group cursor-pointer rounded-lg overflow-hidden transition-all ${
                        selectedItems.has(file.id)
                          ? 'ring-2 ring-blue-500'
                          : 'hover:shadow-lg'
                      }`}
                      onClick={() => toggleSelection(file.id)}
                    >
                      <img
                        src={file.url}
                        alt={file.filename}
                        className="w-full h-32 object-cover"
                      />

                      {selectedItems.has(file.id) && (
                        <div className="absolute inset-0 bg-blue-500/10 flex items-center justify-center">
                          <CheckCircle2 size={32} className="text-blue-500" />
                        </div>
                      )}

                      <button
                        onClick={(e) => {
                          e.stopPropagation();
                          setUploadedFiles(uploadedFiles.filter((f) => f.id !== file.id));
                          const newSelected = new Set(selectedItems);
                          newSelected.delete(file.id);
                          setSelectedItems(newSelected);
                        }}
                        className="absolute top-1 right-1 bg-red-500 text-white p-1 rounded opacity-0 group-hover:opacity-100 transition-opacity"
                      >
                        <X size={16} />
                      </button>
                    </div>
                  ))}
                </div>
              </div>
            )}
          </TabsContent>
        </Tabs>

        <DialogFooter>
          <Button variant="outline" onClick={onClose}>
            Cancel
          </Button>
          <Button
            onClick={handleSelect}
            disabled={selectedItems.size === 0}
          >
            {multiple
              ? `Select (${selectedItems.size})`
              : 'Select'}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  );
}
