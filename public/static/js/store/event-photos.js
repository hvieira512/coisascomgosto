import { StoreLightbox } from "./lightbox.js";
import { reducedMotion } from "./motion.js";

document.addEventListener("click", (event) => {
    const link = event.target.closest("[data-photo-index]");
    const row = link?.closest("[data-event-photos]");
    if (!row || event.metaKey || event.ctrlKey || event.shiftKey) return;

    event.preventDefault();
    StoreLightbox.open(JSON.parse(row.dataset.eventPhotos), Number(link.dataset.photoIndex), {
        thumb: (index) => row.querySelector(`[data-photo-index="${index}"] img`),
    });
});

// A row of years fades out at an edge only while there is more past it, and keeps the year shown in the middle.
for (const wrap of document.querySelectorAll(".event-years-scroll")) {
    const row = wrap.querySelector(".event-years");
    const centre = (item, behavior = "auto") =>
        row.scrollTo({ left: item.offsetLeft + item.offsetWidth / 2 - row.clientWidth / 2, behavior });
    const update = () => {
        const more = [];
        if (row.scrollLeft > 2) more.push("start");
        if (row.scrollLeft + row.clientWidth < row.scrollWidth - 2) more.push("end");
        wrap.dataset.more = more.join(" ");
    };

    const shown = row.querySelector(".active, .event-year-latest");
    if (shown) centre(shown.closest("li"));
    row.addEventListener("shown.bs.tab", (event) => centre(event.target.closest("li"), reducedMotion() ? "auto" : "smooth"));
    row.addEventListener("scroll", update, { passive: true });
    new ResizeObserver(update).observe(row);
}
