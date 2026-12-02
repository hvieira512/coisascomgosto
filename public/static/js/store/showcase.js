/*
 * The hero's stack of pieces. The server draws every card in its place; this
 * deals them: every few seconds the front card swings to the back, and the
 * pill and the dots follow. Dots, a swipe on a phone and the pause button
 * work by hand; the pointer tilts the stack against the filigree on a desktop.
 */
import { pauser, reducedMotion } from "./motion.js";

const ADVANCE_MS = 5000;
const SWIPE_PX = 40;
// A swipe ends on the card's link; the click that follows it is not a visit.
const SWIPE_CLICK_MS = 400;

function mount(showcase) {
    const cards = [...showcase.querySelectorAll(".showcase-card")];
    if (cards.length < 2) return;

    const deck = showcase.querySelector(".showcase-deck");
    const pills = [...showcase.querySelectorAll(".showcase-pill")];
    const dots = [...showcase.querySelectorAll(".showcase-dot")];
    const pauseButton = showcase.querySelector(".showcase-pause");
    let front = 0;
    let timer = 0;
    let swipedAt = 0;

    function show(index, { swing = false } = {}) {
        const leaving = cards[front];
        front = (index + cards.length) % cards.length;

        cards.forEach((card, i) => {
            const slot = (i - front + cards.length) % cards.length;
            card.dataset.slot = String(slot);
            if (slot === 0) {
                card.removeAttribute("tabindex");
                card.removeAttribute("aria-hidden");
            } else {
                card.tabIndex = -1;
                card.setAttribute("aria-hidden", "true");
            }
        });
        if (swing) {
            // A swipe can come before the last swing has settled; start it over.
            leaving.classList.remove("is-leaving");
            void leaving.offsetWidth;
            leaving.classList.add("is-leaving");
        }

        pills.forEach((pill, i) => { pill.hidden = i !== front; });
        dots.forEach((dot, i) => dot.setAttribute("aria-current", String(i === front)));
    }

    const still = reducedMotion();
    const motion = still ? null : pauser(showcase, pauseButton, schedule);

    function schedule() {
        clearTimeout(timer);
        if (motion && !motion.paused) {
            timer = setTimeout(() => {
                show(front + 1, { swing: true });
                schedule();
            }, ADVANCE_MS);
        }
    }

    cards.forEach((card) => card.addEventListener("animationend", () => card.classList.remove("is-leaving")));

    dots.forEach((dot, i) => dot.addEventListener("click", () => {
        if (i !== front) show(i);
        schedule();
    }));

    // Horizontal swipes only; touch-action: pan-y leaves vertical scrolling to the page.
    let start = null;
    deck.addEventListener("pointerdown", (event) => { start = { x: event.clientX, y: event.clientY }; });
    deck.addEventListener("pointercancel", () => { start = null; });
    deck.addEventListener("pointerup", (event) => {
        if (!start) return;
        const dx = event.clientX - start.x;
        const dy = event.clientY - start.y;
        start = null;
        if (Math.abs(dx) < SWIPE_PX || Math.abs(dx) < Math.abs(dy)) return;
        swipedAt = performance.now();
        show(front + (dx < 0 ? 1 : -1), { swing: dx < 0 && !still });
        schedule();
    });
    deck.addEventListener("click", (event) => {
        if (performance.now() - swipedAt < SWIPE_CLICK_MS) event.preventDefault();
    }, true);

    showcase.classList.add("is-live");
    schedule();

    if (!still && matchMedia("(hover: hover) and (pointer: fine)").matches) tilt(showcase.closest("[data-hero]"));
}

/** Sets --px and --py (-1 to 1) on the hero from the pointer, once a frame. */
function tilt(hero) {
    let frame = 0;
    let x = 0;
    let y = 0;

    const apply = () => {
        frame = 0;
        hero.style.setProperty("--px", x.toFixed(3));
        hero.style.setProperty("--py", y.toFixed(3));
    };
    const request = () => { frame ||= requestAnimationFrame(apply); };

    hero.addEventListener("pointermove", (event) => {
        const box = hero.getBoundingClientRect();
        x = ((event.clientX - box.left) / box.width) * 2 - 1;
        y = ((event.clientY - box.top) / box.height) * 2 - 1;
        request();
    });
    hero.addEventListener("pointerleave", () => {
        x = 0;
        y = 0;
        request();
    });
}

document.querySelectorAll("[data-showcase]").forEach(mount);
