import { StoreFilters } from "../filters.js";
import { escapeHtml } from "../../core/html.js";
import { list } from "../../core/api.js";
import { Track } from "../track.js";

const FACET_NAMES = {
    type_id: "Tipo",
    material_id: "Material",
};

// A chip with a real checkbox: these add up, and the box says so.
function renderEntry(group, item, counts) {
    const count = counts.get(item.id) ?? 0;

    return `
      <label class="choice-chip filter-entry">
        <input class="form-check-input" type="checkbox"
               data-filter-group="${group}" data-filter-value="${item.id}"
               data-filter-label="${escapeHtml(item.name)}"${count === 0 ? " disabled" : ""}>
        <span class="filter-name">${escapeHtml(item.name)}</span>
        <span class="count filter-count">${count}</span>
      </label>`;
}

async function loadGroup(group, facets) {
    const { filterGroup, endpoint, collectionKey, facet } = group.dataset;

    let items;
    try {
        items = await list(endpoint, collectionKey);
    } catch (error) {
        group.innerHTML = '<span class="text-body-secondary fs-7">Indisponível</span>';
        return;
    }

    const counts = facets[facet] ?? new Map();
    group.innerHTML = items.map((item) => renderEntry(filterGroup, item, counts)).join("");

    items.forEach((item) => StoreFilters.registerLabel(filterGroup, item.id, item.name));
}

/** The Tipo and Material checkboxes; onPick decides where a tick leads. */
export async function mountFacets(facets, onPick) {
    const root = document.getElementById("filter-groups");
    const boxes = () => root.querySelectorAll("input[data-filter-group]");

    root.addEventListener("change", (event) => {
        const box = event.target.closest("input[data-filter-group]");
        if (!box) return;

        const { filterGroup, filterValue, filterLabel } = box.dataset;
        if (box.checked) Track.filter(FACET_NAMES[filterGroup] ?? filterGroup, filterLabel);
        onPick(filterGroup, filterValue, filterLabel);
    });

    await Promise.all(
        [...root.querySelectorAll("[data-facet]")].map((group) => loadGroup(group, facets))
    );

    return {
        sync() {
            boxes().forEach((box) => {
                box.checked = StoreFilters.isSelected(box.dataset.filterGroup, box.dataset.filterValue);
            });
        },

        // The counts follow the collection that is open. A ticked box stays
        // live even at zero, or it could never be unticked.
        updateCounts(facets) {
            boxes().forEach((box) => {
                const facet = box.closest("[data-facet]").dataset.facet;
                const count = facets[facet]?.get(Number(box.dataset.filterValue)) ?? 0;

                box.closest(".filter-entry").querySelector(".filter-count").textContent = count;
                box.disabled = count === 0 && !box.checked;
            });
        },
    };
}
