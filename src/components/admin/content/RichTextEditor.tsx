import { useState } from "react";
import { BlockNoteSchema, defaultBlockSpecs } from "@blocknote/core";
import type { PartialBlock } from "@blocknote/core";
import { FormattingToolbar, useCreateBlockNote, useEditorState } from "@blocknote/react";
import { BlockNoteView } from "@blocknote/mantine";
import "@blocknote/core/fonts/inter.css";
import "@blocknote/mantine/style.css";
import { ImagePlus } from "lucide-react";
import { toast } from "sonner";
import { uploadMedia } from "../../../api/content";
import GalleryPhotoOrder from "./GalleryPhotoOrder";
import MediaPicker from "../media/MediaPicker";
const editorSchema = BlockNoteSchema.create({
  blockSpecs: {
    paragraph: defaultBlockSpecs.paragraph,
    heading: defaultBlockSpecs.heading,
    bulletListItem: defaultBlockSpecs.bulletListItem,
    numberedListItem: defaultBlockSpecs.numberedListItem,
    checkListItem: defaultBlockSpecs.checkListItem,
    quote: defaultBlockSpecs.quote,
    codeBlock: defaultBlockSpecs.codeBlock,
    divider: defaultBlockSpecs.divider,
    image: defaultBlockSpecs.image,
    table: defaultBlockSpecs.table,
  },
});
type EditorBlock = typeof editorSchema.PartialBlock;
export default function RichTextEditor({
  initialContent,
  onChange,
  readOnly = false,
  multipleImages = false,
}: {
  initialContent: PartialBlock[];
  onChange?: (blocks: PartialBlock[]) => void;
  readOnly?: boolean;
  multipleImages?: boolean;
}) {
  const [insertionBlock, setInsertionBlock] = useState<string | null>(null);
  const editor = useCreateBlockNote({
    schema: editorSchema,
    initialContent: initialContent.length
      ? (initialContent as EditorBlock[])
      : undefined,
    uploadFile: async (file) => {
      try {
        return (await uploadMedia(file)).url;
      } catch (e) {
        toast.error(e instanceof Error ? e.message : "Upload failed");
        throw e;
      }
    },
  });
  const photos = useEditorState({
    editor,
    on: "change",
    selector: () => {
      type ImageBlock = Extract<(typeof editor.document)[number], { type: "image" }>;
      const images: ImageBlock[] = [];
      if (multipleImages) editor.forEachBlock(block => {
        if (block.type === "image" && block.props.url) images.push(block);
        return true;
      });
      return images;
    },
  });

  function movePhoto(from: number, to: number) {
    if (readOnly || from === to || !photos[from] || !photos[to]) return;
    const ordered = photos.slice();
    ordered.splice(to, 0, ...ordered.splice(from, 1));
    // Keep paragraphs and nested content in place while moving complete photo properties.
    editor.transact(() => {
      for (let i = Math.min(from, to); i <= Math.max(from, to); i++) {
        editor.updateBlock(photos[i].id, { type: "image", props: ordered[i].props });
      }
    });
  }
  return (
    <div className={`richtext-editor ${readOnly ? "editor-preview" : ""}`}>
      {multipleImages && !readOnly && photos.length > 1 && (
        <GalleryPhotoOrder photos={photos} onMove={movePhoto} />
      )}
      <BlockNoteView
        editor={editor}
        theme="light"
        editable={!readOnly}
        formattingToolbar={false}
        filePanel={false}
        onChange={() => onChange?.(editor.document)}
      >
        {!readOnly && (
          <div className="pinned-toolbar">
            <FormattingToolbar />
            <button
              type="button"
              onClick={() => setInsertionBlock(editor.getTextCursorPosition().block.id)}
              className="ml-2 inline-flex shrink-0 items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700"
            >
              <ImagePlus className="size-4" />
              {multipleImages ? "Insert images" : "Insert image"}
            </button>
          </div>
        )}
      </BlockNoteView>
      {insertionBlock && (
        <MediaPicker
          multiple={multipleImages}
          onClose={() => setInsertionBlock(null)}
          onChoose={(items) => {
            editor.insertBlocks(
              items.map((media) => ({
                type: "image" as const,
                props: {
                  url: media.url,
                  name: media.title,
                  caption: media.caption,
                },
              })),
              insertionBlock,
              "after",
            );
          }}
        />
      )}
    </div>
  );
}
