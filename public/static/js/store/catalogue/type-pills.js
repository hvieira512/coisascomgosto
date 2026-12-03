import * as StoreFilters from "../filters.js";
import { escapeHtml } from "../../core/html.js";

// Below lg the types sit in a row of pills over the pieces: the same type_id
// filter as the sheet, one tap away. They copy the sidebar's type entries, so
// they offer the same types, in the same order, with the same counts.
const pill = (label, value = null, count = null) => `
      <button class="type-pill" type="button" aria-pressed="false"
              ${value === null ? "" : `data-value="${escapeHtml(value)}" data-label="${escapeHtml(label)}"`}>
        ${escapeHtml(label)}${count === null ? "" : ` <span class="type-pill-count tabular">${escapeHtml(count)}</span>`}
      </button>`;

/** `onPick(value, label)`; value is null for "Todas". */
export function mountTypePills(onPick) {
    const root = document.getElementById("type-pills");
    const pressed = (button) => button.dataset.value === undefined
        ? !StoreFilters.active().type_id
        : StoreFilters.isSelected("type_id", button.dataset.value);

    root.addEventListener("click", (event) => {
        const button = event.target.closest(".type-pill[aria-pressed]");
        if (button) onPick(button.dataset.value ?? null, button.dataset.label);
    });

    function sync() {
        root.querySelectorAll(".type-pill[aria-pressed]").forEach((button) => {
            button.setAttribute("aria-pressed", pressed(button));
        });
    }

    return {
        sync,

        /** Redraws from the sidebar, once its counts are in. */
        render() {
            const entries = [...document.querySelectorAll('.filter-entry:not([hidden]) input[data-filter-group="type_id"]')];
            const focused = root.contains(document.activeElement) ? document.activeElement.dataset.value ?? "" : null;

            root.hidden = entries.length === 0;
            root.innerHTML = pill("Todas") + entries.map((box) => pill(
                box.dataset.filterLabel,
                box.dataset.filterValue,
                box.closest(".filter-entry").querySelector(".filter-count").textContent,
            )).join("");
            sync();

            // Redrawn under the finger or the keyboard: focus stays on the same pill.
            if (focused !== null) {
                [...root.querySelectorAll(".type-pill")].find((b) => (b.dataset.value ?? "") === focused)?.focus();
            }
        },
    };
}
