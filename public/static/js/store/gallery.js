import { ProductPlaceholder } from "../core/placeholder.js";
import { escapeHtml } from "../core/html.js";
import { StoreLightbox } from "./lightbox.js";
import { reducedMotion } from "./motion.js";

export const StoreGallery = (function () {
    // `shown` are the photographs the page was drawn with; render() is for a change of colour.
    function create(root, product, shown) {
        const stage = root.querySelector("#gallery-stage");
        const track = root.querySelector("#stage-track");
        const counter = root.querySelector("#stage-counter");
        const zoom = root.querySelector("#stage-zoom");
        const dots = root.querySelector("#stage-dots");
        const strip = root.querySelector("#thumb-strip");
        const prevButton = root.querySelector("[data-prev]");
        const nextButton = root.querySelector("[data-next]");

        let images = shown;
        let index = 0;

        const slideImage = (position) => track.children[position]?.querySelector("img") ?? null;

        // The stage is a scroll-snap track, so a finger moves the photograph
        // itself; this only keeps the counter, the dots and the strip up with it.
        function mark(next) {
            index = next;
            counter.textContent = `${index + 1} / ${images.length}`;
            [...dots.children].forEach((dot, position) => dot.classList.toggle("is-active", position === index));
            strip.querySelectorAll(".strip-thumb").forEach((thumb, position) => thumb.classList.toggle("is-active", position === index));
        }

        // Where an arrow or a thumbnail sent the track: the photographs it glides
        // past on the way are not marked, or a second click would start from one.
        let heading = null;

        function show(next, instant = false) {
            if (images.length === 0) return;
            mark((next + images.length) % images.length);
            heading = instant ? null : index;
            track.scrollTo({ left: index * track.clientWidth, behavior: instant || reducedMotion() ? "auto" : "smooth" });
        }

        track.addEventListener("scroll", () => requestAnimationFrame(() => {
            const at = Math.round(track.scrollLeft / track.clientWidth);
            if (heading !== null) {
                if (at === heading) heading = null;
                return;
            }
            if (at !== index && at < images.length) mark(at);
        }));
        for (const type of ["pointerdown", "wheel"]) {
            track.addEventListener(type, () => { heading = null; }, { passive: true });
        }

        // The photograph on show stays a moment as a copy over the next colour's
        // and fades off once that has loaded, so a change of colour is not a cut.
        function crossfade() {
            const current = slideImage(index);
            if (reducedMotion() || track.hidden || !current?.currentSrc) return () => {};

            const leaving = Object.assign(current.cloneNode(), { alt: "", className: "stage-leaving" });
            leaving.removeAttribute("loading");
            leaving.setAttribute("aria-hidden", "true");
            track.after(leaving);

            return () => {
                const arriving = slideImage(0);
                const fade = () => {
                    leaving.classList.add("is-gone");
                    setTimeout(() => leaving.remove(), 400);
                };
                if (!arriving || arriving.complete) requestAnimationFrame(fade);
                else {
                    arriving.addEventListener("load", fade, { once: true });
                    arriving.addEventListener("error", fade, { once: true });
                }
            };
        }

        // The page is served with the track and the strip already drawn by store/product.blade.php; keep them alike.
        function renderSlides(all) {
            return all.map((image, position) => `
                <li class="stage-slide">
                  <img src="${escapeHtml(image.url)}" alt="${escapeHtml(image.alt || "")}" ${position ? 'loading="lazy"' : ""}>
                </li>`).join("");
        }

        function renderStrip(all) {
            return `
                <div class="strip-group">
                  <ul class="strip-track">
                    ${all.map((image, position) => `
                      <li>
                        <button class="strip-thumb" type="button" data-index="${position}"
                                aria-label="Ver imagem ${position + 1}">
                          <img src="${escapeHtml(image.url)}"
                               alt="${escapeHtml(image.alt || "")}" loading="lazy">
                        </button>
                      </li>`).join("")}
                  </ul>
                </div>`;
        }

        function render(nextImages, variant = null) {
            const fade = crossfade();
            images = nextImages || [];
            index = 0;

            const hasImages = images.length > 0;
            const navigable = images.length > 1;

            const existing = stage.querySelector(".product-placeholder");
            if (existing) existing.remove();

            track.innerHTML = renderSlides(images);
            track.hidden = !hasImages;
            // A placeholder has nothing to turn or enlarge, so it is no stop on the way to the colours.
            stage.tabIndex = hasImages ? 0 : -1;
            prevButton.disabled = !navigable;
            nextButton.disabled = !navigable;
            counter.hidden = !navigable;
            zoom.hidden = !hasImages;
            dots.hidden = !navigable;
            dots.innerHTML = navigable ? "<span></span>".repeat(images.length) : "";
            strip.hidden = !navigable;
            strip.innerHTML = navigable ? renderStrip(images) : "";

            if (!hasImages) {
                stage.insertAdjacentHTML(
                    "afterbegin",
                    ProductPlaceholder.markup(product, "product-placeholder--stage", variant?.color_set)
                );
                return;
            }

            show(0, true);
            fade();
        }

        const openLightbox = () => StoreLightbox.open(images, index, {
            thumb: slideImage,
            closing: (position) => show(position, true),
        });

        prevButton.addEventListener("click", () => show(index - 1));
        nextButton.addEventListener("click", () => show(index + 1));

        strip.addEventListener("click", (event) => {
            const thumb = event.target.closest(".strip-thumb");
            if (thumb) show(Number(thumb.dataset.index));
        });

        // A swipe scrolls the track and never becomes a click, so a click is a tap.
        track.addEventListener("click", (event) => {
            if (event.target.closest(".stage-slide")) openLightbox();
        });

        stage.addEventListener("keydown", (event) => {
            if (event.key === "ArrowLeft") show(index - 1);
            if (event.key === "ArrowRight") show(index + 1);
            // On the stage only: Enter on an arrow is that arrow's click.
            if ((event.key === "Enter" || event.key === " ") && event.target === stage) {
                event.preventDefault();
                openLightbox();
            }
        });

        return { render };
    }

    return { create };
})();
