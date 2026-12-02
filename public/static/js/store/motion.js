/*
 * What the landing page's moving parts share: a visitor who asked for less
 * motion gets none, and anything that does move stops for its pause button,
 * a pointer resting on it, keyboard focus inside it, or a hidden tab.
 */
export const reducedMotion = () => matchMedia("(prefers-reduced-motion: reduce)").matches;

/**
 * Tracks why `region` should stand still and calls onChange(paused) when the
 * answer changes. `hold(reason, on)` adds a reason of the caller's own.
 */
export function pauser(region, button, onChange) {
    const reasons = new Set();

    function hold(reason, on) {
        const was = reasons.size > 0;
        if (on) reasons.add(reason);
        else reasons.delete(reason);
        if (was !== reasons.size > 0) onChange(reasons.size > 0);
    }

    region.addEventListener("pointerenter", (event) => {
        if (event.pointerType === "mouse") hold("hover", true);
    });
    region.addEventListener("pointerleave", () => hold("hover", false));
    // Focus on the pause button itself is not a reason, or pressing it to
    // play again would change nothing until the visitor tabbed away.
    region.addEventListener("focusin", (event) => hold("focus", event.target !== button));
    region.addEventListener("focusout", (event) => {
        if (!region.contains(event.relatedTarget)) hold("focus", false);
    });
    document.addEventListener("visibilitychange", () => hold("hidden", document.hidden));

    button.hidden = false;
    button.addEventListener("click", () => {
        const pressed = button.getAttribute("aria-pressed") !== "true";
        button.setAttribute("aria-pressed", String(pressed));
        hold("button", pressed);
    });

    if (document.hidden) reasons.add("hidden");

    return {
        get paused() { return reasons.size > 0; },
        hold,
    };
}
