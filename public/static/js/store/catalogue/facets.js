import { StoreFilters } from "../filters.js";
import { escapeHtml } from "../../core/html.js";
import { list } from "../../core/api.js";

// Hidden until the counts are in, so the skeleton gives way to the final list
// rather than to every option and then a cull.
const entry = (group, item) => `
      <label class="filter-entry" hidden>
        <input class="form-check-input" type="checkbox"
               data-filter-group="${group}" data-filter-value="${item.id}"
               data-filter-label="${escapeHtml(item.name)}">
        <span class="filter-name">${escapeHtml(item.name)}</span>
        <span class="filter-count tabular"></span>
      </label>`;

async function fill(options) {
    const { filterGroup, endpoint, collectionKey } = options.dataset;
    try {
        const items = await list(endpoint, collectionKey);
        items.forEach((item) => StoreFilters.registerLabel(filterGroup, item.id, item.name));
        options.insertAdjacentHTML("beforeend", items.map((item) => entry(filterGroup, item)).join(""));
    } catch (error) {
        options.insertAdjacentHTML("beforeend", '<p class="filter-unavailable">Indisponível</p>');
    }
}

/** The sidebar's option lists; `onPick(group, value, label, checked)` on a tick. */
export function mountFacets(onPick) {
    const root = document.getElementById("filter-groups");
    const lists = [...root.querySelectorAll("[data-facet]")];
    const boxes = () => root.querySelectorAll("input[data-filter-group]");
    const ready = Promise.all(lists.map(fill));

    root.addEventListener("change", (event) => {
        const box = event.target.closest("input[data-filter-group]");
        if (!box) return;
        const { filterGroup, filterValue, filterLabel } = box.dataset;
        onPick(filterGroup, filterValue, filterLabel, box.checked);
    });

    return {
        // Settles once every option's label is known.
        ready,

        /** `counts` maps each group to Map(id → pieces). */
        async update(counts) {
            await ready;
            root.querySelectorAll(".filter-entry-skeleton").forEach((skeleton) => skeleton.remove());

            boxes().forEach((box) => {
                const count = counts[box.dataset.filterGroup]?.get(Number(box.dataset.filterValue)) ?? 0;
                box.checked = StoreFilters.isSelected(box.dataset.filterGroup, box.dataset.filterValue);
                const row = box.closest(".filter-entry");
                row.querySelector(".filter-count").textContent = count;
                // A ticked option stays even at nothing, or it could never be unticked.
                row.hidden = count === 0 && !box.checked;
            });
            lists.forEach((options) => {
                options.classList.remove("placeholder-glow");
                options.closest(".filter-group").hidden = !options.querySelector(".filter-entry:not([hidden]), .filter-unavailable");
            });
        },

        sync() {
            boxes().forEach((box) => {
                box.checked = StoreFilters.isSelected(box.dataset.filterGroup, box.dataset.filterValue);
            });
        },
    };
}
