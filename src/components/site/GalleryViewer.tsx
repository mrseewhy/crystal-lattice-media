import { useRef, useState, type MouseEvent, type ReactNode } from "react";

export default function GalleryViewer({ children }: { children: ReactNode }) {
  const dialog = useRef<HTMLDialogElement>(null);
  const strip = useRef<HTMLDivElement>(null);
  const opener = useRef<HTMLAnchorElement | null>(null);
  const [photos, setPhotos] = useState<{ src: string; alt: string; caption: string }[]>([]);
  const [position, setPosition] = useState(0);

  function open(event: MouseEvent<HTMLDivElement>) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target instanceof Element && event.target.closest<HTMLAnchorElement>(".photo-essay figure > a");
    if (!link || !dialog.current?.showModal) return;
    event.preventDefault();
    const links = Array.from(event.currentTarget.querySelectorAll<HTMLAnchorElement>(".photo-essay figure > a"));
    opener.current = link;
    const index = links.indexOf(link);
    setPhotos(links.map(anchor => ({
      src: anchor.href,
      alt: anchor.querySelector("img")?.alt ?? "",
      caption: anchor.parentElement?.querySelector("figcaption")?.textContent ?? "",
    })));
    setPosition(index);
    dialog.current.showModal();
    requestAnimationFrame(() => goTo(index));
  }

  function goTo(index: number) {
    const track = strip.current;
    if (track) track.scrollTop = track.clientHeight * index;
  }

  return <>
    <div onClick={open}>{children}</div>
    <dialog ref={dialog} className="gallery-viewer" aria-label="Gallery photos"
      onClose={() => opener.current?.focus({ preventScroll: true })}
      onKeyDown={event => {
        if (["ArrowLeft", "ArrowRight", "ArrowUp", "ArrowDown"].includes(event.key)) {
          event.preventDefault();
          goTo(position + (["ArrowLeft", "ArrowUp"].includes(event.key) ? -1 : 1));
        }
      }}>
      <div className="gallery-toolbar">
        <button disabled={position === 0} onClick={() => goTo(position - 1)}>Previous</button>
        <span aria-live="polite">{position + 1} / {photos.length}</span>
        <button disabled={position === photos.length - 1} onClick={() => goTo(position + 1)}>Next</button>
        <button autoFocus onClick={() => dialog.current?.close()}>Close</button>
      </div>
      <div className="gallery-strip" ref={strip} onScroll={({ currentTarget }) => {
        setPosition(Math.round(currentTarget.scrollTop / currentTarget.clientHeight));
      }}>
        {photos.map((photo, index) => <figure key={index}>
          <img src={photo.src} alt={photo.alt} />
          {photo.caption && <figcaption>{photo.caption}</figcaption>}
        </figure>)}
      </div>
    </dialog>
  </>;
}
