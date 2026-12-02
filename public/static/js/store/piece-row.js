/*
 * The row of pieces under the hero drifts slowly to the left. It moves the
 * row's own scroll position rather than a transform, so scrolling by hand,
 * snapping and the arrow keys keep working, and it wraps round through a copy
 * of the cards the page never announces.
 */
import { pauser, reducedMotion } from "./motion.js";

const PX_PER_SECOND = 30;
// After a finger lets go, the row waits this long before drifting again.
const TOUCH_REST_MS = 3000;
// Once the row comes into view it rests this long, lined up under its heading,
// before it starts to drift.
const START_REST_MS = 2500;

function mount(row) {
    const list = row.querySelector(".piece-row-list");
    if (reducedMotion() || list.scrollWidth <= row.clientWidth) return;

    const originals = [...list.children];
    for (const item of originals) {
        const copy = item.cloneNode(true);
        copy.setAttribute("aria-hidden", "true");
        copy.querySelectorAll("a").forEach((link) => { link.tabIndex = -1; });
        list.append(copy);
    }
    const span = () => list.children[originals.length].offsetLeft - originals[0].offsetLeft;

    let position = 0;
    let frame = 0;
    let last = 0;

    function step(now) {
        position += last ? (PX_PER_SECOND * (now - last)) / 1000 : 0;
        last = now;
        if (position >= span()) position -= span();
        row.scrollLeft = position;
        frame = requestAnimationFrame(step);
    }

    function drift(paused) {
        cancelAnimationFrame(frame);
        last = 0;
        row.classList.toggle("is-drifting", !paused);
        if (paused) return;
        // Carry on from wherever the visitor left it.
        position = row.scrollLeft;
        frame = requestAnimationFrame(step);
    }

    const motion = pauser(row, document.querySelector(".piece-row-pause"), drift);

    let resting = 0;
    row.addEventListener("pointerdown", (event) => {
        if (event.pointerType === "mouse") return;
        clearTimeout(resting);
        motion.hold("touch", true);
    });
    row.addEventListener("touchend", () => {
        resting = setTimeout(() => motion.hold("touch", false), TOUCH_REST_MS);
    });

    motion.hold("unseen", true);
    let starting = 0;
    new IntersectionObserver(([entry]) => {
        clearTimeout(starting);
        if (!entry.isIntersecting) motion.hold("unseen", true);
        else starting = setTimeout(() => motion.hold("unseen", false), START_REST_MS);
    }).observe(row);
}

document.querySelectorAll("[data-piece-row]").forEach(mount);
