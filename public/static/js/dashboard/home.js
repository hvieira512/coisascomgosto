import { API, list, request } from "../core/api.js";
import { Notify } from "../core/notify.js";
import { escapeHtml, icon } from "../core/html.js";
import { ProductPlaceholder } from "../core/placeholder.js";
import { plural } from "./format.js";

const WINDOWS = [7, 30, 90];
const DEFAULT_DAYS = 7;

function chosenDays() {
    const asked = Number(new URLSearchParams(window.location.search).get("dias"));
    return WINDOWS.includes(asked) ? asked : DEFAULT_DAYS;
}

/** "Filigrana, Bordados e Lenços" */
const names = (all) => all.length > 1
    ? `${all.slice(0, -1).join(", ")} e ${all.at(-1)}`
    : all.join("");

function sparkline(series) {
    const peak = Math.max(0, ...(series ?? []));
    if (!series || series.length < 2 || peak === 0) {
        return `<span class="dash-figure-flat mt-auto" aria-hidden="true"></span>`;
    }

    const step = 100 / (series.length - 1);
    const points = series
        .map((value, index) => `${(index * step).toFixed(1)},${(19 - (value / peak) * 18).toFixed(1)}`)
        .join(" ");

    return `
      <svg class="mt-auto pt-3" viewBox="0 0 100 20" preserveAspectRatio="none"
           width="100%" height="36" aria-hidden="true" focusable="false">
        <polyline points="${points}" fill="none" stroke="currentColor"
                  stroke-width="1.5" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
      </svg>`;
}

function figure(key, label, value, previous, { hasHistory, series }) {
    const delta = value - previous;
    const show = hasHistory && previous > 0 && delta !== 0;

    return `
      <div class="col">
        <div class="dash-figure" data-figure="${key}">
          <span class="fs-7 text-body-secondary">${escapeHtml(label)}</span>
          <b class="dash-figure-value">${value}</b>
          ${show
              ? `<span class="fs-8 ${delta > 0 ? "text-success" : "text-warning-emphasis"}">
                   ${delta > 0 ? "▲" : "▼"} ${Math.abs(delta)} vs. período anterior</span>`
              : ""}
          ${hasHistory ? sparkline(series) : ""}
        </div>
      </div>`;
}

const FIGURES = [
    ["visits", "Visitas"],
    ["views", "Aberturas de peças"],
    ["pieces", "Peças diferentes"],
    ["enquiries", "Pedidos de informação"],
    ["searches", "Procuras"],
];

const DEFINITIONS = [
    ["Visita", "Alguém a abrir a loja. Conta uma vez por visita."],
    ["Abertura", "A página de uma peça. Também uma vez por visita."],
    ["Pedido", "Um clique em «Pedir informações»."],
];

function renderTotals({ totals, previous, daily, window: win }, days) {
    const hasHistory = Boolean(win.counting_since);
    const since = hasHistory
        ? ` · a contar desde ${new Date(win.counting_since).toLocaleDateString("pt-PT")}`
        : "";
    document.getElementById("window-line").textContent = `Últimos ${days} dias${since}`;

    const cards = FIGURES.map(([key, label]) =>
        figure(key, label, totals[key], previous[key], { hasHistory, series: daily[key] })
    ).join("");

    document.getElementById("totals").innerHTML = `
      <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-2">${cards}</div>
      ${hasHistory
          ? `<dl class="dash-defs row row-cols-1 row-cols-md-3 g-2 mb-0">${DEFINITIONS.map(([term, text]) => `
               <div class="col"><dt>${term}</dt><dd>${text}</dd></div>`).join("")}</dl>`
          : `<p class="dash-defs mb-0 text-body-secondary">Ainda não há nada registado. A contagem
               começa quando alguém visitar a loja.</p>`}`;
}

const quiet = (text, name = "message-circle") => `
    <p class="dash-empty-inset mb-0"><span class="disc disc-sm disc-calm">${icon(name)}</span>${escapeHtml(text)}</p>`;

function nothing(counting_since, text, name) {
    return counting_since ? quiet(text, name) : `<p class="text-body-secondary mb-0">—</p>`;
}

const thumbs = new Map();

async function thumbOf(piece) {
    if (!thumbs.has(piece.id)) {
        thumbs.set(piece.id, request(API.products.get(piece.id)).then(
            (product) => product.primary_image
                ? `<img class="dash-row-thumb" src="${escapeHtml(product.primary_image.url)}" alt="">`
                : ProductPlaceholder.markup(product, "dash-row-thumb"),
            () => `<span class="dash-row-thumb"></span>`,
        ));
    }
    return thumbs.get(piece.id);
}

async function renderMostViewed({ top_products: pieces, window: win }, call) {
    const target = document.getElementById("most-viewed");

    if (!pieces.length) {
        target.innerHTML = nothing(win.counting_since, "Ninguém abriu uma peça neste período.", "eye");
        return;
    }

    const pictures = await Promise.all(pieces.map(thumbOf));
    if (call !== latest) return;
    target.innerHTML = `
      <ul class="list-unstyled mb-0 dash-panel-rows">
        ${pieces.map((piece, i) => `
          <li>
            ${pictures[i]}
            <a class="flex-grow-1 fw-medium text-body min-w-0"
               href="/dashboard/products?q=${encodeURIComponent(piece.name)}">${escapeHtml(piece.name)}</a>
            <b class="tabular">${piece.views}</b>
            ${piece.enquiries
                ? `<span class="badge rounded-pill bg-success-subtle text-success-emphasis">${plural(piece.enquiries, "pedido", "pedidos")}</span>`
                : `<span class="fs-7 text-body-secondary text-nowrap">sem pedidos</span>`}
          </li>`).join("")}
      </ul>`;
}

function renderAskedColors({ top_color_sets: sets, window: win }) {
    const target = document.getElementById("asked-colors");

    target.innerHTML = sets.length
        ? `<ul class="list-unstyled mb-0 dash-panel-rows">${sets.map((set) => `
              <li><span class="flex-grow-1">${escapeHtml(set.name)}</span>
                  <b class="tabular">${set.enquiries}</b></li>`).join("")}</ul>`
        : nothing(win.counting_since, "Ninguém perguntou por uma cor neste período.");
}

function renderTopFilters({ top_filters: filters, window: win }) {
    const target = document.getElementById("top-filters");

    target.innerHTML = filters.length
        ? `<ul class="list-unstyled mb-0 dash-panel-rows">${filters.map((filter) => `
              <li>
                <span class="fs-7 text-body-secondary" style="width:4.5rem">${escapeHtml(filter.facet)}</span>
                <span class="flex-grow-1">${escapeHtml(filter.label)}</span>
                <b class="tabular">${filter.count}</b>
              </li>`).join("")}</ul>`
        : nothing(win.counting_since, "Ninguém filtrou neste período.", "sliders-horizontal");
}

function renderCatalogue({ catalogue }) {
    const labels = {
        // null when the window reaches back before pieces were dated at all, and 0
        // is nothing to announce.
        products: (n) => (n === 1 ? "peça" : "peças")
            + (catalogue.added ? ` · ${plural(catalogue.added, "nova", "novas")}` : ""),
        color_sets: (n) => n === 1 ? "conjunto de cor" : "conjuntos de cor",
        collections: (n) => n === 1 ? "colecção" : "colecções",
        colors: (n) => n === 1 ? "cor" : "cores",
    };

    Object.entries(labels).forEach(([key, label]) => {
        const card = document.querySelector(`[data-stat="${key}"]`);
        card.querySelector("b").textContent = catalogue[key];
        card.querySelector("[data-stat-label]").textContent = label(catalogue[key]);
    });
}

/** What the shop is missing: pieces without a photograph, collections without a cover, each linked to its fix. */
async function renderTodo() {
    const [{ products, pagination }, collections, colors] = await Promise.all([
        request(API.products.list, { params: { has_photos: 0, limit: 1 }, partial: true }),
        list(API.collections.list, "collections"),
        list(API.colors.list, "colors"),
    ]);

    document.querySelector("[data-stat-dots]").innerHTML = colors.slice(0, 3)
        .map((c) => `<span class="dash-swatch" style="background:${escapeHtml(c.hex)}"></span>`).join("");

    const pieces = pagination.total;
    const uncovered = collections.filter((c) => !c.image_url).map((c) => escapeHtml(c.name));
    if (!pieces && !uncovered.length) return;

    const plain = uncovered.length === 1 ? "está" : "estão";
    let title;
    let text;
    if (pieces) {
        title = pieces === 1
            ? `${escapeHtml(products[0].name)} ainda não tem fotografia`
            : `${pieces} peças ainda não têm fotografia`;
        text = `Na loja ${pieces === 1 ? "aparece" : "aparecem"} com o desenho do tipo.`
            + (uncovered.length ? ` ${names(uncovered)} também ${plain} sem capa.` : "");
    } else {
        title = uncovered.length === 1
            ? `${uncovered[0]} ainda não tem capa`
            : `${uncovered.length} colecções ainda não têm capa`;
        text = `No catálogo ${uncovered.length === 1 ? "aparece" : "aparecem"} sem fotografia.`;
    }

    const todo = document.getElementById("todo");
    todo.innerHTML = `
        <span class="disc disc-lg">${icon("image-off", "icon-lg")}</span>
        <div class="flex-grow-1 min-w-0" style="flex-basis: 20rem">
          <p class="fs-7 mb-1">Por fazer</p>
          <h2 id="todo-title">${title}</h2>
          <p class="mb-0">${text}</p>
        </div>
        <div class="d-flex flex-wrap gap-3">
          ${pieces ? `<a href="/dashboard/products?fotos=none">${pieces === 1 ? "Fotografar a peça" : "Fotografar as peças"}</a>` : ""}
          ${uncovered.length ? `<a href="/dashboard/collections">Ver colecções</a>` : ""}
        </div>`;
    todo.hidden = false;
}

function markWindow(days) {
    document.querySelectorAll("[data-days]").forEach((button) => {
        const on = Number(button.dataset.days) === days;
        button.classList.toggle("active", on);
        button.setAttribute("aria-pressed", String(on));
    });
}

let latest = 0;

async function load(days) {
    // Two period buttons pressed quickly: only the last one pressed may paint.
    const call = ++latest;
    markWindow(days);

    let overview;
    try {
        overview = await request(API.analytics.overview, { params: { days } });
    } catch (error) {
        if (call !== latest) return;
        Notify.error("Não foi possível carregar o painel.");
        console.error(error);
        return;
    }
    if (call !== latest) return;

    renderCatalogue(overview);
    renderTotals(overview, days);
    renderAskedColors(overview);
    renderTopFilters(overview);
    await renderMostViewed(overview, call);
}

document.querySelector("[data-days]")?.parentElement?.addEventListener("click", (event) => {
    const button = event.target.closest("[data-days]");
    if (!button) return;

    const days = Number(button.dataset.days);
    const url = new URL(window.location.href);
    url.searchParams.set("dias", String(days));
    window.history.replaceState({}, "", url);

    load(days);
});

load(chosenDays());
renderTodo().catch((error) => console.error(error));
