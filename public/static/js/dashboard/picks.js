import { escapeHtml } from "../core/html.js";

/* A toggle you press to include, several at a time: the collections a colour
   set appears in, the colour sets a piece is made in. The pressed state on the
   buttons is the state, read back once, at submit. */

export const pickChip = (id, label, chosen) => `
  <button type="button" data-pick="${id}" aria-pressed="${chosen}"
          class="color-chip${chosen ? " is-active" : ""}">${escapeHtml(label)}</button>`;

export function wirePicks(container) {
    container.addEventListener("click", (event) => {
        const chip = event.target.closest("[data-pick]");
        if (!chip) return;

        const on = chip.getAttribute("aria-pressed") !== "true";
        chip.setAttribute("aria-pressed", String(on));
        chip.classList.toggle("is-active", on);
    });
}

export const picked = (container) =>
    [...container.querySelectorAll('[data-pick][aria-pressed="true"]')]
        .map((chip) => Number(chip.dataset.pick));
