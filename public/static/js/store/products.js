import { API, list, request } from "../core/api.js";
import { StoreFilters } from "./filters.js";
import { mountCollections } from "./catalogue/collections.js";
import { mountFacets } from "./catalogue/facets.js";
import { mountPagination } from "./catalogue/pagination.js";
import { cardSkeleton, productCard } from "./catalogue/cards.js";
import { Track } from "./track.js";

(function () {
    const root = document.getElementById("catalogue");
    const main = root.querySelector(".catalogue-main");
    const grid = document.getElementById("product-grid");
    const collectionGrid = document.getElementById("collection-grid");
    const crumbs = document.getElementById("grid-crumbs");
    const title = document.getElementById("catalogue-title");
    const lead = document.getElementById("catalogue-lead");
    const emptyNotice = document.getElementById("grid-empty");
    const emptyMessage = emptyNotice.querySelector("[data-empty-message]");
    const resultCount = document.getElementById("result-count");
    const searchInput = document.getElementById("filter-search");
    const chosenBadge = document.getElementById("filters-chosen");
    const showButton = document.getElementById("filters-show");
    const clearButtons = root.querySelectorAll("[data-clear-filters]");

    const pieces = (n) => (n === 1 ? "1 peça" : `${n} peças`);

    let page = 1;
    let reported = null;
    let facetPanel;
    // The collections with pieces at all. With none, the page is the pieces alone.
    let collections = [];
    // Photographs for the "Todas as peças" tile.
    let mosaic = [];
    // Filters change faster than the API answers; only the latest draw may paint.
    let drawing = 0;

    const facetCache = new Map();

    function facets(params = {}) {
        const key = JSON.stringify(params);
        if (!facetCache.has(key)) {
            const loading = request(API.products.facets, { params }).then((payload) => ({
                total: payload.total ?? 0,
                ...Object.fromEntries(
                    Object.entries(payload)
                        .filter(([, rows]) => Array.isArray(rows))
                        .map(([facet, rows]) => [facet, new Map(rows.map((row) => [row.id, row.count]))])
                ),
            }));
            loading.catch(() => facetCache.delete(key));
            facetCache.set(key, loading);
        }
        return facetCache.get(key);
    }

    function fail() {
        emptyNotice.hidden = false;
        emptyMessage.textContent = "Não foi possível carregar as peças.";
    }

    function found(total, status = pieces(total)) {
        emptyNotice.hidden = total > 0;
        emptyMessage.textContent = "Nenhuma peça corresponde aos filtros escolhidos.";
        resultCount.textContent = status;
        if (root.dataset.view === "collections") {
            title.innerHTML = `Tudo o que fazemos <span class="title-count tabular">· ${pieces(total)}</span>`;
        }
        showButton.textContent = total > 0 ? `Ver ${pieces(total)}` : "Nenhuma peça";
    }

    const pagination = mountPagination((wanted) => {
        page = wanted;
        loadProducts();
        main.scrollIntoView({ block: "start" });
    });

    const tiles = mountCollections((id, name) => {
        if (id) {
            StoreFilters.set("collection_id", id, name, { push: true });
            Track.filter("Colecção", name);
        } else {
            StoreFilters.set("all", "1", null, { push: true });
        }
        if (root.getBoundingClientRect().top < 0) root.scrollIntoView({ block: "start" });
    });

    crumbs.addEventListener("click", (event) => {
        const back = event.target.closest("a[data-crumb-collections]");
        if (!back) return;

        event.preventDefault();
        searchInput.value = "";
        StoreFilters.leave();
    });

    clearButtons.forEach((button) => button.addEventListener("click", () => {
        StoreFilters.clearAll();
        searchInput.value = "";
    }));

    window.addEventListener("popstate", () => {
        StoreFilters.reload();
        searchInput.value = StoreFilters.get("q") || "";
    });

    let searchTimer;
    searchInput.addEventListener("input", (event) => {
        clearTimeout(searchTimer);
        const value = event.target.value.trim();
        searchTimer = setTimeout(() => StoreFilters.set("q", value || null), 250);
    });

    // Collections first, unless one is open, everything was asked for, or
    // something was searched.
    const showingCollections = () =>
        collections.length > 0
        && !StoreFilters.get("collection_id") && !StoreFilters.get("all") && !StoreFilters.get("q");

    function setView(view) {
        root.dataset.view = view;
        collectionGrid.hidden = view !== "collections";
        grid.hidden = view === "collections";
        crumbs.hidden = view === "collections" || collections.length === 0;

        const open = collections.find((c) => String(c.id) === StoreFilters.get("collection_id"));
        title.textContent = view === "collections"
            ? "Tudo o que fazemos"
            : open?.name ?? (StoreFilters.get("collection_id") ? StoreFilters.labelFor("collection_id", StoreFilters.get("collection_id")) : "Todas as peças");
        lead.textContent = (view === "pieces" && open?.description) || root.dataset.lead;
    }

    async function loadCollections(token) {
        setView("collections");
        pagination.render(1, 1);
        collectionGrid.classList.toggle("is-loading", collectionGrid.children.length > 0);

        const { type_id, material_id } = StoreFilters.active();
        let counts;
        try {
            counts = await facets({ type_id, material_id });
        } catch (error) {
            if (token !== drawing) return;
            collectionGrid.classList.remove("is-loading", "placeholder-glow");
            collectionGrid.innerHTML = "";
            fail();
            return;
        }
        if (token !== drawing) return;

        collectionGrid.classList.remove("is-loading");
        tiles.render(collections, counts.collections ?? new Map(), counts.total, mosaic);
        found(counts.total);
    }

    async function loadProducts(token = drawing) {
        setView("pieces");

        // `all` only says which grid is on screen; the API would not know it.
        const { all, ...filters } = StoreFilters.active();
        const params = { ...filters, page, limit: 9, photographed_first: 1 };

        grid.classList.toggle("is-loading", grid.children.length > 0);

        let payload;
        try {
            payload = await request(API.products.list, { params });
        } catch (error) {
            if (token !== drawing) return;
            grid.classList.remove("is-loading");
            grid.innerHTML = "";
            fail();
            return;
        }
        if (token !== drawing) return;

        grid.classList.remove("is-loading");
        const products = payload.products || [];
        grid.innerHTML = products.map(productCard).join("");

        const { total, pages } = payload.pagination;
        found(total, pages > 1 ? `${pieces(total)} · página ${page} de ${pages}` : pieces(total));
        pagination.render(page, pages || 1);

        const term = StoreFilters.get("q");
        if (term && term !== reported) {
            reported = term;
            Track.search(term, total);
        }
    }

    function draw() {
        const token = ++drawing;
        facetPanel.sync();

        const chosen = StoreFilters.selections().length;
        chosenBadge.hidden = chosen === 0;
        chosenBadge.textContent = chosen;
        clearButtons.forEach((button) => { button.disabled = chosen === 0; });

        const openId = StoreFilters.get("collection_id");
        // A failed count leaves the panel as it was; the grid reports the failure.
        facets(openId ? { collection_id: openId } : {}).then((counts) => {
            if (token === drawing) facetPanel.updateCounts(counts);
        }).catch(() => {});

        return showingCollections() ? loadCollections(token) : loadProducts(token);
    }

    (async function init() {
        searchInput.value = StoreFilters.get("q") || "";
        // Not known yet whether there are collections; the skeleton is the likelier guess.
        if (!StoreFilters.get("collection_id") && !StoreFilters.get("all") && !StoreFilters.get("q")) {
            collectionGrid.hidden = false;
            tiles.skeleton();
        } else {
            root.dataset.view = "pieces";
            grid.innerHTML = cardSkeleton.repeat(6);
        }

        let counts;
        let every;
        let photographed;
        try {
            [counts, every, photographed] = await Promise.all([
                facets(),
                list(API.collections.list, "collections", { orEmpty: true }),
                request(API.products.list, { params: { limit: 6, photographed_first: 1 }, partial: true }).catch(() => ({})),
            ]);
        } catch (error) {
            collectionGrid.hidden = true;
            fail();
            return;
        }
        every.forEach((collection) => StoreFilters.registerLabel("collection_id", collection.id, collection.name));
        collections = every.filter((collection) => (counts.collections?.get(collection.id) ?? 0) > 0);
        mosaic = (photographed.products ?? []).map((p) => p.primary_image?.url).filter(Boolean);

        // From the collections a tick goes straight to the pieces it picks.
        facetPanel = await mountFacets(counts, (group, value, label) => {
            StoreFilters.toggle(group, value, label, { open: showingCollections() });
        });

        StoreFilters.onChange(() => {
            page = 1;
            draw();
        });

        draw();
    })();
})();
