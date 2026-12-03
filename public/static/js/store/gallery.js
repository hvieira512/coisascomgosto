import { ProductPlaceholder } from "../core/placeholder.js";
import { StoreLightbox } from "./lightbox.js";
import { reducedMotion } from "./motion.js";

// `shown` are the photographs the page was drawn with; render() is for a change of colour.
export function createGallery(root, product, shown) {
    const gallery = root.querySelector("#gallery");
    const stage = root.querySelector("#gallery-stage");
    const track = root.querySelector("#stage-track");
    const counter = root.querySelector("#stage-counter");
    const zoom = root.querySelector("#stage-zoom");
    const strip = root.querySelector("#thumb-strip");
    const arrows = gallery.querySelectorAll("[data-bs-slide]");
    const carousel = bootstrap.Carousel.getOrCreateInstance(gallery, { interval: false, touch: true });

    let images = shown;
    let index = 0;

    const slideImage = (position) => track.children[position]?.querySelector("img") ?? null;

    gallery.addEventListener("slide.bs.carousel", (event) => {
        // Bootstrap announces a slide over no photographs at all before it gives up on it.
        if (event.to < 0) return;
        index = event.to;
        counter.textContent = `${index + 1} / ${images.length}`;
    });

    // Without .slide Bootstrap moves at once, so the viewer shrinks back into the photograph it closed on.
    function jump(position) {
        gallery.classList.remove("slide");
        carousel.to(position);
        gallery.classList.add("slide");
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

    function clone(templateId, image, position) {
        const element = root.querySelector(templateId).content.firstElementChild.cloneNode(true);
        const img = element.querySelector("img");
        Object.assign(img, { src: image.url, alt: image.alt || "" });
        if (image.width) Object.assign(img, { width: image.width, height: image.height });
        element.classList.toggle("active", position === 0);
        return element;
    }

    function thumb(image, position) {
        const button = clone("#strip-thumb", image, position);
        button.dataset.bsSlideTo = position;
        button.setAttribute("aria-label", `Ver imagem ${position + 1}`);
        if (position === 0) button.setAttribute("aria-current", "true");
        return button;
    }

    function render(nextImages, variant = null) {
        const fade = crossfade();
        images = nextImages || [];
        index = 0;

        const hasImages = images.length > 0;
        const navigable = images.length > 1;

        stage.querySelector(".product-placeholder")?.remove();

        track.replaceChildren(...images.map((image, position) => clone("#stage-slide", image, position)));
        strip.replaceChildren(...images.map(thumb));
        track.hidden = !hasImages;
        // A placeholder has nothing to turn or enlarge, so it is no stop on the way to the colours.
        stage.tabIndex = hasImages ? 0 : -1;
        arrows.forEach((arrow) => { arrow.disabled = !navigable; });
        counter.hidden = !navigable;
        counter.textContent = `1 / ${images.length}`;
        zoom.hidden = !hasImages;
        strip.hidden = !navigable;

        if (!hasImages) {
            stage.insertAdjacentHTML(
                "afterbegin",
                ProductPlaceholder.markup(product, "product-placeholder--stage", variant?.color_set)
            );
            return;
        }

        fade();
    }

    const openLightbox = () => StoreLightbox.open(images, index, { thumb: slideImage, closing: jump });

    // A swipe never becomes a click, so a click is a tap.
    track.addEventListener("click", (event) => {
        if (event.target.closest(".carousel-item")) openLightbox();
    });

    // Bootstrap turns the photograph on the arrow keys; Enter on an arrow is that arrow's click.
    stage.addEventListener("keydown", (event) => {
        if ((event.key === "Enter" || event.key === " ") && event.target === stage) {
            event.preventDefault();
            openLightbox();
        }
    });

    return { render };
}
