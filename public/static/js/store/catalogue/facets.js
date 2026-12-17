import * as StoreFilters from "../filters.js";

/** The sidebar's option lists; `onPick(group, value)` on a tick or untick. */
export function mountFacets(onPick) {
    const root = document.getElementById("filter-groups");
    const lists = [...root.querySelectorAll("[data-facet]")];
    const boxes = () => root.querySelectorAll("input[data-filter-group]");
    // The options are in the page (StoreController::products); the chips read their names from here.
    boxes().forEach((box) => StoreFilters.registerLabel(box.dataset.filterGroup, box.dataset.filterValue, box.dataset.filterLabel));

    root.addEventListener("change", (event) => {
        const box = event.target.closest("input[data-filter-group]");
        if (!box) return;
        onPick(box.dataset.filterGroup, box.dataset.filterValue);
    });

    return {
        /** `counts` maps each group to Map(id → pieces). */
        async update(counts) {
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
                options.closest(".filter-group").hidden = !options.querySelector(".filter-entry:not([hidden])");
            });
        },

        sync() {
            boxes().forEach((box) => {
                box.checked = StoreFilters.isSelected(box.dataset.filterGroup, box.dataset.filterValue);
            });
        },
    };
}
