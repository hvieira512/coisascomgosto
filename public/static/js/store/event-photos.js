import { StoreLightbox } from "./lightbox.js";

document.addEventListener("click", (event) => {
    const link = event.target.closest("[data-photo-index]");
    const row = link?.closest("[data-event-photos]");
    if (!row || event.metaKey || event.ctrlKey || event.shiftKey) return;

    event.preventDefault();
    StoreLightbox.open(JSON.parse(row.dataset.eventPhotos), Number(link.dataset.photoIndex), {
        thumb: (index) => row.querySelector(`[data-photo-index="${index}"] img`),
    });
});
