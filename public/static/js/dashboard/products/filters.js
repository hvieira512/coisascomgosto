import { escapeHtml } from "../../core/html.js";
import { filterValues, onFilter } from "../format.js";
import { reference } from "./reference.js";

const form = document.getElementById("product-filters");
let mounted = false;

// Each filter and the word the address keeps it under.
const IN_URL = [["q", "q"], ["type_id", "tipo"], ["collection_id", "colecao"], ["photos", "fotos"]];

// The filters as API parameters. `photos` overrides the photograph filter, so the
// count of pieces without one can be asked under the same other filters.
export function filterParams({ photos = photoFilter() } = {}) {
    const { q, type_id, collection_id } = filterValues(form);
    return { q, type_id, collection_id, has_photos: photos && Number(photos === "some") };
}

export const photoFilter = () => form.elements.namedItem("photos").value;

export const isFiltered = () => Object.values(filterValues(form)).some(Boolean);

/* Also writes the filters to the address, in the words applyUrlFilters reads,
   so a reload or Back from the shop keeps them. */
function reflectState() {
    document.getElementById("filter-clear").hidden = !isFiltered();

    const values = filterValues(form);
    const url = new URL(window.location.href);
    IN_URL.forEach(([field, key]) => {
        if (values[field]) url.searchParams.set(key, values[field]);
        else url.searchParams.delete(key);
    });
    history.replaceState(null, "", url);
}

export async function mountFilters(onChange) {
    // Called again after every save; a second mount appended every option and
    // every listener again, so one change fetched the list several times.
    if (mounted) return;
    mounted = true;

    const { types, collections } = await reference();
    const options = (items) => items.map((item) => `<option value="${item.id}">${escapeHtml(item.name)}</option>`).join("");
    form.elements.namedItem("type_id").insertAdjacentHTML("beforeend", options(types));
    form.elements.namedItem("collection_id").insertAdjacentHTML("beforeend", options(collections));

    onFilter(form, () => {
        reflectState();
        onChange(1);
    }, 250);

    // The head's "N sem fotografia".
    document.addEventListener("click", (event) => {
        if (!event.target.closest("[data-show-missing]")) return;
        event.preventDefault();
        form.elements.namedItem("photos").value = "none";
        reflectState();
        onChange(1);
    });

    applyUrlFilters();
}

// A value the address carries that no option offers is left out.
function applyUrlFilters() {
    const params = new URLSearchParams(window.location.search);

    IN_URL.forEach(([field, key]) => {
        const value = params.get(key);
        const control = form.elements.namedItem(field);
        if (value && (control.tagName !== "SELECT" || [...control.options].some((o) => o.value === value))) {
            control.value = value;
        }
    });

    reflectState();
}
