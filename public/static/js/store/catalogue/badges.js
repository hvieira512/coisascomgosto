import { StoreFilters } from "../filters.js";
import { escapeHtml } from "../../core/html.js";

export function mountBadges(searchInput) {
    const row = document.getElementById("active-filters");
    const clearButton = document.getElementById("clear-filters");

    function remove(badge) {
        const { removeFilter: group, removeValue: value } = badge.dataset;
        StoreFilters.clear(group, value ?? null);
        if (group === "q") searchInput.value = "";
    }

    row.addEventListener("click", (event) => {
        const badge = event.target.closest("[data-remove-filter]");
        if (badge) remove(badge);
    });

    clearButton.addEventListener("click", () => {
        StoreFilters.clearAll();
        searchInput.value = "";
    });

    return {
        render() {
            const chosen = StoreFilters.selections();
            row.hidden = chosen.length === 0;
            clearButton.hidden = chosen.length === 0;

            row.innerHTML = chosen
                .map(({ group, value }) => {
                    const groupLabel = StoreFilters.GROUPS[group].label;
                    const valueLabel = StoreFilters.labelFor(group, value);
                    return `
                      <button type="button" class="filter-badge"
                              data-remove-filter="${group}" data-remove-value="${escapeHtml(value)}"
                              title="Remover ${escapeHtml(valueLabel)}">
                        ${escapeHtml(groupLabel)}: ${escapeHtml(valueLabel)}
                        <span class="btn-close btn-close-white" aria-hidden="true"></span>
                      </button>`;
                })
                .join("");
        },
    };
}
