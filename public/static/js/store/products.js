import { API, request } from "../core/api.js";
import { escapeHtml, icon } from "../core/html.js";
import { StoreFilters } from "./filters.js";
import { mountFacets } from "./catalogue/facets.js";
import { mountPagination } from "./catalogue/pagination.js";
import { cardSkeleton, productCard, productRow, rowSkeleton } from "./catalogue/cards.js";
import { Track } from "./track.js";

// Fills whole rows of two (phone, lg) and of three (xl).
const LIMIT = 12;
const VIEW_KEY = "ccg-catalogue-view";
// A quick answer paints straight over the results on screen; only a slow one
// earns a skeleton, or every tick would flash.
const SKELETON_DELAY = 150;
// Each group is counted without its own choices, so a second option in the
// same group still says what it would add.
const FACETS = { collection_id: "collections", type_id: "types", material_id: "materials" };

const pieces = (n) => (n === 1 ? "1 peça" : `${n} peças`);

function storedView() {
    try {
        return localStorage.getItem(VIEW_KEY) === "list" ? "list" : "grid";
    } catch (error) {
        return "grid";
    }
}

function storeView(view) {
    try {
        localStorage.setItem(VIEW_KEY, view);
    } catch (error) {
        // No storage (a private window): the choice lasts the visit.
    }
}

const results = document.getElementById("product-results");
const main = document.querySelector(".catalogue-main");
const emptyNotice = document.getElementById("grid-empty");
const emptyMessage = emptyNotice.querySelector("[data-empty-message]");
const resultCount = document.getElementById("result-count");
const searchInput = document.getElementById("filter-search");
const chosenBadge = document.getElementById("filters-chosen");
const showButton = document.getElementById("filters-show");
const chips = document.getElementById("active-filters");
const clearButtons = document.querySelectorAll("[data-clear-filters]");

let view = storedView();
let products = [];
let reported = null;
let drawing = 0;

const facetCache = new Map();

function facets(params) {
    const key = JSON.stringify(params);
    if (!facetCache.has(key)) {
        const loading = request(API.products.facets, { params }).then((payload) =>
            Object.fromEntries(
                Object.entries(payload)
                    .filter(([, rows]) => Array.isArray(rows))
                    .map(([facet, rows]) => [facet, new Map(rows.map((row) => [row.id, row.count]))])
            )
        );
        loading.catch(() => facetCache.delete(key));
        facetCache.set(key, loading);
    }
    return facetCache.get(key);
}

async function counts() {
    const filters = StoreFilters.active();
    return Object.fromEntries(await Promise.all(Object.entries(FACETS).map(async ([group, facet]) => {
        const { [group]: own, ...others } = filters;
        return [group, (await facets(others))[facet] ?? new Map()];
    })));
}

function layout() {
    results.className = view === "list" ? "list-rows product-rows" : "row row-cols-2 row-cols-xl-3 g-2 g-lg-3";
    results.dataset.view = view;
}

function paint() {
    layout();
    results.innerHTML = products.map(view === "list" ? productRow : productCard).join("");
}

function skeleton() {
    layout();
    results.innerHTML = (view === "list" ? rowSkeleton : cardSkeleton).repeat(products.length || LIMIT);
}

function renderChips() {
    const chosen = StoreFilters.selections();
    chips.hidden = chosen.length === 0;
    chips.innerHTML = chosen.map(({ group, value }) => {
        const name = StoreFilters.GROUPS[group];
        const label = escapeHtml(StoreFilters.labelFor(group, value));
        return `
          <li>
            <button class="filter-chip" type="button" data-group="${group}" data-value="${escapeHtml(value)}"
                    aria-label="Tirar o filtro ${name}: ${label}">
              <span class="filter-chip-group">${name}</span> ${label}${icon("x", "icon-sm")}
            </button>
          </li>`;
    }).join("");
}

function found(total, status) {
    emptyNotice.hidden = total > 0;
    emptyMessage.textContent = "Nenhuma peça corresponde aos filtros escolhidos.";
    resultCount.textContent = status;
    showButton.textContent = total > 0 ? `Ver ${pieces(total)}` : "Nenhuma peça";
}

function fail() {
    products = [];
    paint();
    emptyNotice.hidden = false;
    emptyMessage.textContent = "Não foi possível carregar as peças.";
    resultCount.textContent = "";
}

const pagination = mountPagination((wanted) => {
    StoreFilters.goTo(wanted);
    main.scrollIntoView({ block: "start" });
    // The page buttons are redrawn; focus waits on the count for the new page.
    resultCount.focus({ preventScroll: true });
});

const facetPanel = mountFacets((group, value, label, checked) => {
    if (checked) Track.filter(StoreFilters.GROUPS[group], label);
    StoreFilters.toggle(group, value);
});

async function loadProducts(token) {
    const page = StoreFilters.page();
    const params = { ...StoreFilters.active(), page, limit: LIMIT, photographed_first: 1 };

    results.setAttribute("aria-busy", "true");
    const slow = setTimeout(() => {
        if (token === drawing) skeleton();
    }, SKELETON_DELAY);

    let payload;
    try {
        payload = await request(API.products.list, { params });
    } catch (error) {
        clearTimeout(slow);
        if (token === drawing) {
            results.removeAttribute("aria-busy");
            fail();
        }
        return;
    }
    clearTimeout(slow);
    if (token !== drawing) return;

    const { total, pages } = payload.pagination;
    // An old link or Back can name a page the filters no longer reach.
    if (page > Math.max(pages, 1)) {
        StoreFilters.goTo(Math.max(pages, 1), { push: false });
        return;
    }

    results.removeAttribute("aria-busy");
    products = payload.products ?? [];
    paint();

    found(total, pages > 1 ? `${pieces(total)} · página ${page} de ${pages}` : pieces(total));
    pagination.render(page, pages || 1);

    const term = StoreFilters.term();
    if (term && term !== reported) {
        reported = term;
        Track.search(term, total);
    }
}

function draw() {
    const token = ++drawing;
    facetPanel.sync();
    renderChips();

    const chosen = StoreFilters.selections().length;
    chosenBadge.hidden = chosen === 0;
    chosenBadge.textContent = chosen;
    clearButtons.forEach((button) => {
        button.disabled = chosen === 0;
        if (button.closest(".filters-head")) button.hidden = chosen === 0;
    });
    if (document.activeElement !== searchInput) searchInput.value = StoreFilters.term();

    // A failed count leaves the sidebar as it was; the results report the failure.
    counts().then((c) => {
        if (token === drawing) facetPanel.update(c);
    }).catch(() => {});

    return loadProducts(token);
}

chips.addEventListener("click", (event) => {
    const chip = event.target.closest(".filter-chip");
    if (!chip) return;
    const at = [...chips.querySelectorAll(".filter-chip")].indexOf(chip);
    StoreFilters.toggle(chip.dataset.group, chip.dataset.value);
    // The chips are redrawn; focus moves to the one that took its place.
    const left = chips.querySelectorAll(".filter-chip");
    (left[Math.min(at, left.length - 1)] ?? resultCount).focus();
});

// The button hides or disables itself, which would drop focus to the page.
// In the sheet focus skips the search box, or a phone would raise its keyboard.
clearButtons.forEach((button) => button.addEventListener("click", () => {
    StoreFilters.clearAll();
    (button.closest(".filters-foot") ? showButton : searchInput).focus();
}));

document.querySelectorAll('input[name="catalogue-view"]').forEach((radio) => {
    radio.checked = radio.value === view;
    radio.addEventListener("change", () => {
        view = radio.value;
        storeView(view);
        if (results.hasAttribute("aria-busy") && results.querySelector(".product-skeleton")) skeleton();
        else paint();
    });
});

let searchTimer;
searchInput.addEventListener("input", (event) => {
    clearTimeout(searchTimer);
    const value = event.target.value.trim();
    searchTimer = setTimeout(() => StoreFilters.search(value), 250);
});

// Pinned only while it fits, with the 1.5rem it sits below the top at; a
// folded group can make it fit.
const sidebar = document.querySelector(".filters");
const pin = () => sidebar.classList.toggle("is-pinned", sidebar.offsetHeight + 48 <= window.innerHeight);
new ResizeObserver(pin).observe(sidebar);
window.addEventListener("resize", pin);

window.addEventListener("popstate", () => StoreFilters.reload());
StoreFilters.onChange(draw);

layout();
draw();
// A link's filters are drawn as chips before their names have loaded.
facetPanel.ready.then(renderChips);
