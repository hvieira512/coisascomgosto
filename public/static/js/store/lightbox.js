import { escapeHtml } from "../core/html.js";
import { reducedMotion } from "./motion.js";

// Opening waits on the library, so a second tap in that time would stack a second viewer on the first.
let open = false;
let viewer = null;

// Back on a phone closes the viewer rather than leaving the page.
addEventListener("popstate", () => viewer?.close());

export const StoreLightbox = {
    /**
     * `images` carry the width and height stored with them; one without is
     * measured as it loads. `thumb(i)` is the <img> on the page photograph i
     * grows from and shrinks back into, and `closing(i)` is told which one
     * that will be before it is looked for.
     */
    async open(images, index = 0, { thumb = () => null, closing = () => {} } = {}) {
        if (!images || images.length === 0 || open) return;
        open = true;

        // Most visits never open a photograph, so the library arrives on the first click.
        const { default: PhotoSwipe } = await import("../../photoswipe/photoswipe.esm.min.js")
            .catch((error) => { open = false; throw error; });

        const items = images.map((image, position) => ({
            src: image.url,
            alt: image.alt || "",
            width: image.width || 1600,
            height: image.height || 1600,
            unsized: !image.width,
            msrc: position === index ? thumb(position)?.currentSrc : undefined,
            thumbCropped: true,
        }));
        const still = reducedMotion();

        const pswp = new PhotoSwipe({
            dataSource: items,
            index,
            bgOpacity: 1,
            preload: [1, 2],
            showHideAnimationType: still ? "fade" : "zoom",
            showAnimationDuration: still ? 0 : 333,
            hideAnimationDuration: still ? 0 : 333,
            zoomAnimationDuration: still ? 0 : 333,
            // Room for the caption, and from md for the thumbnails under it and the arrows beside it.
            paddingFn: (viewport) => {
                const phone = viewport.x < 768;
                return {
                    top: 64,
                    bottom: phone ? 96 : images.length > 1 ? 136 : 80,
                    left: phone ? 0 : 72,
                    right: phone ? 0 : 72,
                };
            },
            closeTitle: "Fechar",
            zoomTitle: "Ampliar",
            arrowPrevTitle: "Anterior",
            arrowNextTitle: "Seguinte",
            errorMsg: "Esta fotografia não abriu. Verifique a ligação e tente outra vez.",
        });

        // PhotoSwipe animates a swipe but jumps on arrows, keys and goTo(); its
        // own moveIndexBy() takes an animate flag, so every change slides.
        pswp.goTo = (position) => pswp.mainScroll.moveIndexBy(pswp.getLoopedIndex(position) - pswp.potentialIndex, !still);

        pswp.addFilter("thumbEl", (element, data, position) => thumb(position) ?? element);
        // A photograph shown whole (object-fit: contain) sits inside its box, not across it.
        pswp.addFilter("thumbBounds", (bounds, data, position) => {
            const image = thumb(position);
            if (!image || getComputedStyle(image).objectFit !== "contain") return bounds;
            const box = image.getBoundingClientRect();
            const scale = Math.min(box.width / data.width, box.height / data.height);
            return {
                x: box.left + (box.width - data.width * scale) / 2,
                y: box.top + (box.height - data.height * scale) / 2,
                w: data.width * scale,
            };
        });

        pswp.on("loadComplete", ({ content }) => {
            const item = items[content.index];
            if (!item.unsized || !content.element?.naturalWidth) return;
            Object.assign(item, { width: content.element.naturalWidth, height: content.element.naturalHeight, unsized: false });
            pswp.refreshSlideContent(content.index);
        });

        pswp.on("uiRegister", () => {
            pswp.ui.registerElement({
                name: "caption",
                order: 9,
                isButton: false,
                appendTo: "root",
                onInit: (element) => pswp.on("change", () => {
                    element.textContent = pswp.currSlide.data.alt;
                }),
            });
            if (images.length < 2) return;
            pswp.ui.registerElement({
                name: "thumbs",
                order: 10,
                isButton: false,
                appendTo: "root",
                onInit: (element) => {
                    element.innerHTML = images.map((image, position) => `
                        <button type="button" aria-label="Fotografia ${position + 1}">
                          <img src="${escapeHtml(image.url)}" alt="" loading="lazy" decoding="async">
                        </button>`).join("");
                    element.addEventListener("click", (event) => {
                        const button = event.target.closest("button");
                        if (button) pswp.goTo([...element.children].indexOf(button));
                    });
                    pswp.on("change", () => [...element.children].forEach((button, position) => {
                        const current = position === pswp.currIndex;
                        button.setAttribute("aria-current", String(current));
                        if (current) {
                            element.scrollTo({
                                left: button.offsetLeft - (element.clientWidth - button.offsetWidth) / 2,
                                behavior: still ? "auto" : "smooth",
                            });
                        }
                    }));
                },
            });
        });

        pswp.on("beforeOpen", () => history.pushState({ viewer: true }, ""));
        pswp.on("close", () => {
            closing(pswp.currIndex);
            if (history.state?.viewer) history.back();
        });
        // A close asked for while it is still opening is dropped, so Back pressed then is acted on here.
        pswp.on("openingAnimationEnd", () => {
            viewer = pswp;
            if (!history.state?.viewer) pswp.close();
        });
        pswp.on("destroy", () => {
            open = false;
            viewer = null;
        });
        pswp.init();
    },
};
