import { useState } from "react";
import { ArrowLeft, ArrowRight } from "lucide-react";

type Photo = { id: string; props: { url: string; caption: string; name: string } };

export default function GalleryPhotoOrder({ photos, onMove }: {
  photos: Photo[];
  onMove: (from: number, to: number) => void;
}) {
  const [dragged, setDragged] = useState<string | null>(null);
  const [target, setTarget] = useState<string | null>(null);

  function endDrag() {
    setDragged(null);
    setTarget(null);
  }

  return (
    <section aria-label="Gallery photo order" className="border-b border-gray-200 p-5">
      <h3 className="text-sm font-semibold">Gallery photo order</h3>
      <p className="mt-1 text-xs text-gray-600">
        Drag a photo onto another to take its position, or use the arrows.
      </p>
      <ol className="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
        {photos.map(({ id, props }, index) => {
          const label = props.caption || props.name || `Photo ${index + 1}`;
          return (
            <li key={id} draggable
              onDragStart={event => {
                event.dataTransfer.effectAllowed = "move";
                event.dataTransfer.setData("text/plain", id);
                setDragged(id);
              }}
              onDragOver={event => {
                if (!dragged) return;
                event.preventDefault();
                event.dataTransfer.dropEffect = "move";
                setTarget(id);
              }}
              onDrop={event => {
                if (!dragged) return;
                event.preventDefault();
                onMove(photos.findIndex(photo => photo.id === dragged), index);
                endDrag();
              }}
              onDragEnd={endDrag}
              className={`overflow-hidden rounded-lg border bg-white cursor-grab active:cursor-grabbing ${target === id && dragged !== id ? "ring-2 ring-green-700" : "border-gray-200"}`}>
              <img draggable={false} src={props.url} alt={label} className="aspect-video w-full object-cover" />
              <div className="flex items-center justify-between px-1 text-xs">
                <button type="button" aria-label={`Move ${label} earlier`} disabled={index === 0}
                  className="p-2 disabled:opacity-30" onClick={() => onMove(index, index - 1)}>
                  <ArrowLeft size={16} />
                </button>
                <span>{index + 1}</span>
                <button type="button" aria-label={`Move ${label} later`} disabled={index === photos.length - 1}
                  className="p-2 disabled:opacity-30" onClick={() => onMove(index, index + 1)}>
                  <ArrowRight size={16} />
                </button>
              </div>
            </li>
          );
        })}
      </ol>
    </section>
  );
}
