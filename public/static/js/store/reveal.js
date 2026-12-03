/*
 * The landing page's sections rise into place the first time they scroll
 * into view, their headings and cards one after another. Only sections still
 * below the screen when the page loads wait to be seen, and only this script
 * hides them: without it, or for a visitor who asked for less motion, every
 * section is simply there.
 */
import { reducedMotion } from "./motion.js";

const STEP_MS = 60;
const RISE_MS = 420;

const items = (section) => [...section.children].flatMap((child) =>
    child.matches("header, ol, ul, .row") ? [...child.children] : [child]);

function reveal(section) {
    const shown = items(section);
    section.classList.replace("reveal-wait", "reveal-in");
    // Gone once risen, so the items' own transitions (a card's hover) are theirs again.
    setTimeout(() => {
        section.classList.remove("reveal-in");
        for (const item of shown) {
            item.removeAttribute("data-reveal");
            item.style.removeProperty("--reveal-step");
        }
    }, RISE_MS + STEP_MS * shown.length);
}

if (!reducedMotion() && "IntersectionObserver" in window) {
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            observer.unobserve(entry.target);
            reveal(entry.target);
        }
    }, { rootMargin: "0px 0px -10% 0px" });

    for (const section of document.querySelectorAll("main > .store-band")) {
        if (section.getBoundingClientRect().top < innerHeight) continue;
        items(section).forEach((item, index) => {
            item.dataset.reveal = "";
            item.style.setProperty("--reveal-step", Math.min(index, 5));
        });
        section.classList.add("reveal-wait");
        observer.observe(section);
    }

    // A printout has no scrolling to bring them in.
    addEventListener("beforeprint", () => document.querySelectorAll(".reveal-wait").forEach(reveal));
}
