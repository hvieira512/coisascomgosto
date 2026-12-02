/*
 * The row of pieces under the hero drifts slowly to the left. It moves the
 * row's own scroll position rather than a transform, so scrolling by hand,
 * dragging with the mouse and the arrow keys keep working, and it runs the
 * window's full width, wrapping round through copies of the cards on both
 * sides that the page never announces.
 */
import { pauser, reducedMotion } from "./motion.js";

const PX_PER_SECOND = 30;
// After a finger or a drag lets go, the row waits this long before drifting again.
const HAND_REST_MS = 3000;
// A mouse that moves less than this between press and release clicked the card.
const DRAG_THRESHOLD_PX = 5;
// Once the row comes into view it rests this long, lined up under its heading,
// before it starts to drift.
const START_REST_MS = 2500;

function mount(row) {
    const list = row.querySelector(".piece-row-list");
    if (reducedMotion() || row.scrollWidth <= row.clientWidth) return;

    const originals = [...list.children];
    const copy = (item) => {
        const clone = item.cloneNode(true);
        clone.setAttribute("aria-hidden", "true");
        clone.querySelectorAll("a").forEach((link) => { link.tabIndex = -1; });
        return clone;
    };
    // One set ahead of the pieces fills the window left of the heading; enough
    // behind them that the widest screen never runs out before the row wraps.
    list.prepend(...originals.map(copy));
    const span = () => originals[0].offsetLeft - list.children[0].offsetLeft;
    const behind = Math.ceil(Math.max(screen.width, row.clientWidth) / span());
    for (let i = 0; i < behind; i++) list.append(...originals.map(copy));

    // The row's left padding scrolls out with the copies; it never scrolls back in.
    const inset = () => parseFloat(getComputedStyle(row).paddingLeft);
    const wrap = (left) => inset() + ((((left - inset()) % span()) + span()) % span());
    row.classList.add("is-live");
    // At rest the first piece sits under the heading, as it does without the copies.
    let home = span();
    row.scrollLeft = home;
    // Thumbs, wheels and arrow keys scroll the row natively; keep them inside the loop too.
    const keepInLoop = () => {
        const left = row.scrollLeft;
        if (left < inset() || left >= inset() + span()) row.scrollLeft = wrap(left);
    };
    row.addEventListener("scroll", keepInLoop);
    // A new width moves the heading and resizes the cards: a row still at rest
    // goes back under the heading, one that has moved just stays in the loop.
    let resizing = 0;
    addEventListener("resize", () => {
        clearTimeout(resizing);
        resizing = setTimeout(() => {
            if (Math.abs(row.scrollLeft - home) >= 1) return keepInLoop();
            home = span();
            row.scrollLeft = home;
        }, 150);
    });

    let position = 0;
    let frame = 0;
    let last = 0;

    function step(now) {
        position += last ? (PX_PER_SECOND * (now - last)) / 1000 : 0;
        last = now;
        position = wrap(position);
        row.scrollLeft = position;
        frame = requestAnimationFrame(step);
    }

    function drift(paused) {
        cancelAnimationFrame(frame);
        last = 0;
        if (paused) return;
        // Carry on from wherever the visitor left it.
        position = row.scrollLeft;
        frame = requestAnimationFrame(step);
    }

    const motion = pauser(row, document.querySelector(".piece-row-pause"), drift);

    let resting = 0;
    const rest = () => {
        clearTimeout(resting);
        resting = setTimeout(() => motion.hold("hand", false), HAND_REST_MS);
    };
    const hold = () => {
        clearTimeout(resting);
        motion.hold("hand", true);
    };
    row.addEventListener("touchend", rest);

    // A finger scrolls the row natively; a mouse drags it here.
    let drag = null;
    let dragged = false;
    row.addEventListener("pointerdown", (event) => {
        if (event.pointerType !== "mouse") hold();
        else if (event.button === 0) {
            drag = { x: event.clientX, left: row.scrollLeft };
            dragged = false;
        }
    });
    row.addEventListener("pointermove", (event) => {
        // The button may have come up outside the window, unseen by the row.
        if (!drag || !(event.buttons & 1)) return;
        const moved = event.clientX - drag.x;
        if (!dragged && Math.abs(moved) < DRAG_THRESHOLD_PX) return;
        if (!dragged) {
            dragged = true;
            hold();
            row.setPointerCapture(event.pointerId);
            row.classList.add("is-dragging");
        }
        row.scrollLeft = wrap(drag.left - moved);
    });
    const release = () => {
        if (!drag) return;
        drag = null;
        if (!dragged) return;
        row.classList.remove("is-dragging");
        rest();
        // Cleared after the click the release may fire, so Enter on a card still opens it.
        setTimeout(() => { dragged = false; });
    };
    row.addEventListener("pointerup", release);
    row.addEventListener("pointercancel", release);
    // The press and release of a drag land on a card; that is not a click on it.
    row.addEventListener("click", (event) => {
        if (dragged) event.preventDefault();
    }, true);
    // Nor does a press focus the card, which would hold the drift until the
    // visitor clicked elsewhere, or start the browser dragging the link or its
    // photograph out instead of the row.
    row.addEventListener("mousedown", (event) => {
        if (event.button === 0) event.preventDefault();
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
