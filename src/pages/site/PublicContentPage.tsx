import { useLoaderData, useSearchParams } from "react-router";
import type { PublicPageData } from "../../seo/pageData";

import GalleryViewer from "../../components/site/GalleryViewer";
import ContactForm from "../../components/site/ContactForm";
import type { MouseEvent } from "react";

function playSampleLesson(event: MouseEvent<HTMLDivElement>) {
  if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
  const preview = event.target instanceof Element && event.target.closest("a.lesson-preview");
  if (!preview) return;
  event.preventDefault();
  const player = document.createElement("iframe");
  player.title = "Sample lesson: Five tips to improve your English vocabulary";
  player.allow = "autoplay; encrypted-media; picture-in-picture";
  player.allowFullscreen = true;
  player.referrerPolicy = "strict-origin-when-cross-origin";
  player.src = "https://www.youtube-nocookie.com/embed/1KR3_jAkpcA?autoplay=1&playsinline=1";
  preview.replaceWith(player);
  player.focus();
}

type Page = PublicPageData & { headerHtml?: string; interiorHtml?: string };
export default function PublicContentPage() {
  const page = useLoaderData() as Page;
  const [query] = useSearchParams();
  const interior = (
    <div onClick={page.path === "/" ? playSampleLesson : undefined} dangerouslySetInnerHTML={{ __html: page.interiorHtml ?? "" }} />
  );
  const header = page.headerHtml && <div dangerouslySetInnerHTML={{ __html: page.headerHtml }} />;
  if (page.path === "/gallery/") return <>{header}<GalleryViewer>{interior}</GalleryViewer></>;
  if (page.path !== "/contact-us/") return <>{header}{interior}</>;
  const subject = (query.get("programme") || query.get("service") || "").slice(
    0,
    200,
  );
  return (
    <>
      {header}
      <article className="frame folio contact-grid">
        <section className="enquiry-form">
          <h2>{subject || "Send an enquiry"}</h2>
          <ContactForm
            key={subject}
            subject={subject}
            service={!!query.get("service")}
          />
        </section>
        {interior}
      </article>
    </>
  );
}
