import { API, request } from "../../core/api.js";
import { ColorSet } from "../../core/color-set.js";
import { Notify } from "../../core/notify.js";
import { ProductPlaceholder } from "../../core/placeholder.js";
import { escapeHtml, icon } from "../../core/html.js";
import { emptyState, plural, rowMenu } from "../format.js";
import { filterParams, isFiltered, photoFilter } from "./filters.js";

const productList = document.getElementById("product-list");

export const photoCount = (product) =>
    (product.images ?? []).length
    + product.variants.reduce((n, v) => n + (v.images ?? []).length, 0);

export const thumb = (product) => product.primary_image
    ? `<img class="dash-row-thumb" src="${escapeHtml(product.primary_image.url)}" alt="">`
    : ProductPlaceholder.markup(product, "dash-row-thumb");

const noPhoto = `<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">${icon("image-off")}Sem fotografia</span>`;

const sizes = (product) => {
    const all = product.sizes ?? [];
    if (all.length === 0) return "tamanho único";
    return all.length === 1 ? escapeHtml(all[0].name) : `${all.length} tamanhos`;
};

function colourSets(product) {
    const [first, second] = product.variants;
    if (!first) return `<span class="badge rounded-pill badge-quiet">Sem cores</span>`;

    const more = (n, cls) => n > 0 ? `<span class="color-set-more ${cls}">+${n}</span>` : "";
    return ColorSet.badge(first.color_set)
        + (second ? ColorSet.badge(second.color_set, "dash-row-wide") : "")
        + more(product.variants.length - 2, "dash-row-wide")
        + more(product.variants.length - 1, "dash-row-narrow");
}

const row = (product) => {
    const photos = photoCount(product);
    const type = escapeHtml(product.type.name);

    return `
      <li class="dash-row" data-product-id="${product.id}">
        ${thumb(product)}
        <div class="min-w-0">
          <span class="dash-row-name">${escapeHtml(product.name)}</span>
          <span class="dash-row-sub dash-row-wide">${type} · ${sizes(product)}</span>
          <span class="dash-row-sub dash-row-narrow">${type} · ${photos
              ? plural(photos, "fotografia", "fotografias")
              : `<span class="text-warning-emphasis">sem fotografia</span>`}</span>
        </div>
        <div class="dash-row-sets">${colourSets(product)}</div>
        <div class="dash-row-cell dash-row-wide">${
            product.collections.map((c) => escapeHtml(c.name)).join(" · ") || "—"}</div>
        <div class="dash-row-cell dash-row-wide">${photos
            ? plural(photos, "fotografia", "fotografias") : noPhoto}</div>
        ${rowMenu("product", product.id, product.name, {
            view: `/products/${product.id}`, deleteLabel: "Apagar peça…", go: true,
        })}
      </li>`;
};

const renderEmpty = () => {
    productList.innerHTML = isFiltered()
        ? emptyState({
            icon: "filter-x",
            title: "Nenhuma peça corresponde aos filtros",
            text: "Tire um filtro ou procure por outra palavra.",
            action: `<button class="btn btn-secondary" type="button" data-clear-filters>Limpar filtros</button>`,
        })
        : emptyState({
            icon: "package",
            title: "Ainda sem peças",
            text: "Crie a primeira com «Nova peça». Só o nome e o tipo são precisos; o resto vem depois.",
        });
};

let catalogueTotal = null;

const renderCount = (total, missing) => {
    const line = document.getElementById("product-count");
    const pieces = isFiltered() && catalogueTotal !== null
        ? `${total} de ${plural(catalogueTotal, "peça", "peças")}`
        : plural(total, "peça", "peças");
    // Asks for the pieces it counts: the same filter the Fotografias pill sets.
    const link = missing && photoFilter() !== "none"
        ? `<a class="badge rounded-pill bg-warning-subtle text-warning-emphasis" href="?fotos=none"
              data-show-missing>${icon("image-off")}${missing} sem fotografia</a>`
        : "";
    line.innerHTML = `<span>${pieces}</span>${link}`;
    document.getElementById("product-shown").textContent = total
        ? `A mostrar ${productList.querySelectorAll(":scope > [data-product-id]").length} de ${total}` : "";
};

const renderPager = ({ page, pages }) => {
    document.getElementById("product-pager").hidden = pages <= 1;
    document.getElementById("pager-label").textContent = `Página ${page} de ${pages}`;
    document.getElementById("pager-prev").disabled = page <= 1;
    document.getElementById("pager-next").disabled = page >= pages;
};

const renderProducts = (products) => {
    productList.classList.remove("is-loading");
    if (!products.length) return renderEmpty();
    productList.innerHTML = products.map(row).join("");
};

// Pages rather than the whole catalogue: a list of every piece stopped being
// possible at the API's hundred-row limit.
const PAGE_SIZE = 50;
let currentPage = 1;
let latest = 0;

/** How many of the filtered pieces have no photograph, asked of the server. */
const countMissing = async (total) => {
    if (photoFilter() === "none") return total;
    if (photoFilter() === "some") return 0;

    const { pagination } = await request(API.products.list, {
        params: { ...filterParams({ photos: "none" }), limit: 1 },
        partial: true,
    });
    return pagination.total;
};

const countCatalogue = async () => {
    if (!isFiltered()) return null;
    const { pagination } = await request(API.products.list, { params: { limit: 1 }, partial: true });
    return pagination.total;
};

/** Page `page` of the filtered pieces; a filter change asks for page 1, a save for the same page. */
export const fetchProducts = async (page = currentPage) => {
    // A filter changed while the previous fetch was still counting: whatever
    // that fetch still has to say is about a list nobody is looking at anymore.
    const call = ++latest;
    currentPage = page;
    // The rows on screen stay and dim; the first load has the skeleton.
    productList.classList.add("is-loading");
    try {
        const { products, pagination } = await request(API.products.list, {
            params: { ...filterParams(), page, limit: PAGE_SIZE },
        });
        if (call !== latest) return;

        // The last piece of the last page was deleted: show the page before.
        if (!products.length && page > 1) return fetchProducts(Math.max(1, pagination.pages));

        renderProducts(products);
        renderPager(pagination);
        const [missing, all] = await Promise.all([countMissing(pagination.total), countCatalogue()]);
        if (call !== latest) return;
        catalogueTotal = all;
        renderCount(pagination.total, missing);
    } catch (error) {
        productList.classList.remove("is-loading");
        Notify.error("Erro ao buscar peças");
        console.error("Error fetching products:", error);
    }
};

document.getElementById("pager-prev")?.addEventListener("click", () => fetchProducts(currentPage - 1));
document.getElementById("pager-next")?.addEventListener("click", () => fetchProducts(currentPage + 1));
