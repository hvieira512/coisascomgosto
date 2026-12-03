import { StoreLightbox } from "./lightbox.js";

document.addEventListener("click", (event) => {
    const year = event.target.closest("[data-event-year]");
    if (year) {
        const card = year.closest("article");
        card.querySelectorAll("[data-event-year]").forEach((button) => {
            button.setAttribute("aria-pressed", String(button === year));
        });
        card.querySelectorAll("[data-event-photos]").forEach((row) => {
            row.hidden = row.id !== year.getAttribute("aria-controls");
        });
        return;
    }

    const link = event.target.closest("[data-photo-index]");
    const row = link?.closest("[data-event-photos]");
    if (!row || event.metaKey || event.ctrlKey || event.shiftKey) return;

    event.preventDefault();
    StoreLightbox.open(JSON.parse(row.dataset.eventPhotos), Number(link.dataset.photoIndex), {
        thumb: (index) => row.querySelector(`[data-photo-index="${index}"] img`),
    });
});
