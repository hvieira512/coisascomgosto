import { ProductPlaceholder } from "../core/placeholder.js";
import { escapeHtml } from "../core/html.js";
import { StoreLightbox } from "./lightbox.js";
import { reducedMotion } from "./motion.js";

export const StoreGallery = (function () {
    // `shown` are the photographs the page was drawn with; render() is for a change of colour.
    function create(root, product, shown) {
        const stage = root.querySelector("#gallery-stage");
        const stageImage = root.querySelector("#stage-image");
        const counter = root.querySelector("#stage-counter");
        const zoom = root.querySelector("#stage-zoom");
        const strip = root.querySelector("#thumb-strip");
        const prevButton = root.querySelector("[data-prev]");
        const nextButton = root.querySelector("[data-next]");

        let images = shown;
        let index = 0;

        // The photograph on show stays a moment as a copy over the next one and
        // fades off once that has loaded, so a change of colour is not a cut.
        function crossfade(image) {
            const leaving = !reducedMotion() && !stageImage.hidden && stageImage.currentSrc
                ? Object.assign(stageImage.cloneNode(), { id: "", alt: "", className: "stage-leaving" })
                : null;
            if (leaving) {
                leaving.setAttribute("aria-hidden", "true");
                stageImage.after(leaving);
            }

            stageImage.src = image.url;
            stageImage.alt = image.alt || "";
            if (!leaving) return;

            const fade = () => {
                leaving.classList.add("is-gone");
                setTimeout(() => leaving.remove(), 400);
            };
            if (stageImage.complete) requestAnimationFrame(fade);
            else {
                stageImage.addEventListener("load", fade, { once: true });
                stageImage.addEventListener("error", fade, { once: true });
            }
        }

        function show(next) {
            if (images.length === 0) return;

            index = (next + images.length) % images.length;
            const image = images[index];

            crossfade(image);
            counter.textContent = `${index + 1} / ${images.length}`;

            const track = strip.querySelector(".strip-track");
            strip.querySelectorAll(".strip-thumb").forEach((thumb, position) => {
                const isActive = position === index;
                thumb.classList.toggle("is-active", isActive);
                // Scrolls the row only: scrollIntoView would also scroll the page to a strip below the fold.
                if (isActive && track) {
                    const offset = thumb.getBoundingClientRect().left - track.getBoundingClientRect().left;
                    track.scrollTo({
                        left: track.scrollLeft + offset - (track.clientWidth - thumb.offsetWidth) / 2,
                        behavior: reducedMotion() ? "auto" : "smooth",
                    });
                }
            });
        }

        // The page is served with this strip already drawn by store/product.blade.php; keep the two alike.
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
            images = nextImages || [];
            index = 0;

            const hasImages = images.length > 0;

            const existing = stage.querySelector(".product-placeholder");
            if (existing) existing.remove();

            stageImage.hidden = !hasImages;
            // A placeholder has nothing to turn or enlarge, so it is no stop on the way to the colours.
            stage.tabIndex = hasImages ? 0 : -1;

            if (!hasImages) {
                prevButton.disabled = true;
                nextButton.disabled = true;
                counter.hidden = true;
                zoom.hidden = true;
                strip.hidden = true;
                strip.innerHTML = "";

                stage.insertAdjacentHTML(
                    "afterbegin",
                    ProductPlaceholder.markup(product, "product-placeholder--stage", variant?.color_set)
                );
                return;
            }

            const navigable = images.length > 1;
            prevButton.disabled = !navigable;
            nextButton.disabled = !navigable;
            counter.hidden = !navigable;
            zoom.hidden = false;
            strip.hidden = !navigable;

            strip.innerHTML = navigable ? renderStrip(images) : "";

            show(0);
        }

        prevButton.addEventListener("click", () => show(index - 1));
        nextButton.addEventListener("click", () => show(index + 1));

        strip.addEventListener("click", (event) => {
            const thumb = event.target.closest(".strip-thumb");
            if (thumb) show(Number(thumb.dataset.index));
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

        const openLightbox = () => StoreLightbox.open(images, index);

        const SWIPE_THRESHOLD = 40;
        let startX = null;
        let startY = null;

        stage.addEventListener("pointerdown", (event) => {
            startX = event.clientX;
            startY = event.clientY;
        });

        stage.addEventListener("pointerup", (event) => {
            if (startX === null) return;

            const dx = event.clientX - startX;
            const dy = event.clientY - startY;
            startX = null;

            if (Math.abs(dx) > SWIPE_THRESHOLD && Math.abs(dx) > Math.abs(dy)) {
                show(index + (dx < 0 ? 1 : -1));
                return;
            }

            if (Math.abs(dx) < 8 && Math.abs(dy) < 8 &&
                !event.target.closest("[data-prev], [data-next]")) {
                openLightbox();
            }
        });

        stage.addEventListener("pointercancel", () => {
            startX = null;
        });

        return { render };
    }

    return { create };
})();
