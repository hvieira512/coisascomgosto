import { API, request } from "../core/api.js";
import { escapeHtml, icon } from "../core/html.js";
import { plural, thumb } from "./format.js";

const WINDOWS = [7, 30, 90];
const DEFAULT_DAYS = 7;

function chosenDays() {
    const asked = Number(new URLSearchParams(window.location.search).get("dias"));
    return WINDOWS.includes(asked) ? asked : DEFAULT_DAYS;
}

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

function renderTotals({ totals, previous, daily, window: win }, days) {
    const hasHistory = Boolean(win.counting_since);
    const since = hasHistory
        ? ` · a contar desde ${new Date(win.counting_since).toLocaleDateString("pt-PT")}`
        : "";
    document.getElementById("window-line").textContent = `Últimos ${days} dias${since}`;

    document.getElementById("totals").innerHTML = FIGURES.map(([key, label]) =>
        figure(key, label, totals[key], previous[key], { hasHistory, series: daily[key] })
    ).join("");
    document.getElementById("totals-defs").hidden = !hasHistory;
    document.getElementById("totals-none").hidden = hasHistory;
}

const quiet = (text, name = "message-circle") => `
    <p class="dash-empty-inset mb-0"><span class="disc disc-sm disc-calm">${icon(name)}</span>${escapeHtml(text)}</p>`;

// "Ainda ninguém … nestes 7 dias.", and where a longer window exists, a nudge to it.
function nothing(counting_since, days, what, name) {
    if (!counting_since) return `<p class="text-body-secondary mb-0">—</p>`;
    const longer = WINDOWS.find((window_) => window_ > days);
    return quiet(`Ainda ninguém ${what} nestes ${days} dias.${longer ? ` Experimente os ${longer} dias.` : ""}`, name);
}

/* A piece deleted since keeps its counts under the name it had, with nothing to
   open and no picture left to show. */
const mostViewedPiece = (piece) => piece.removed
    ? `<span class="dash-row-thumb" aria-hidden="true"></span>
       <span class="flex-grow-1 min-w-0 text-body-secondary">${escapeHtml(piece.name)}
         <span class="d-block fs-8">peça removida</span></span>`
    : `${thumb(piece)}
       <a class="flex-grow-1 fw-medium text-body min-w-0"
          href="/dashboard/products?q=${encodeURIComponent(piece.name)}">${escapeHtml(piece.name)}</a>`;

function renderMostViewed({ top_products: pieces, window: win }, days) {
    const target = document.getElementById("most-viewed");

    if (!pieces.length) {
        target.innerHTML = nothing(win.counting_since, days, "abriu uma peça", "eye");
        return;
    }

    target.innerHTML = `
      <ul class="list-unstyled mb-0 dash-panel-rows">
        ${pieces.map((piece) => `
          <li>
            ${mostViewedPiece(piece)}
            <b class="tabular">${piece.views}</b>
            ${piece.enquiries
                ? `<span class="badge rounded-pill bg-success-subtle text-success-emphasis">${plural(piece.enquiries, "pedido", "pedidos")}</span>`
                : `<span class="fs-7 text-body-secondary text-nowrap">sem pedidos</span>`}
          </li>`).join("")}
      </ul>`;
}

function renderAskedColors({ top_color_sets: sets, window: win }, days) {
    const target = document.getElementById("asked-colors");

    target.innerHTML = sets.length
        ? `<ul class="list-unstyled mb-0 dash-panel-rows">${sets.map((set) => `
              <li><span class="flex-grow-1">${escapeHtml(set.name)}</span>
                  <b class="tabular">${set.enquiries}</b></li>`).join("")}</ul>`
        : nothing(win.counting_since, days, "perguntou por uma cor");
}

function renderTopFilters({ top_filters: filters, window: win }, days) {
    const target = document.getElementById("top-filters");

    target.innerHTML = filters.length
        ? `<ul class="list-unstyled mb-0 dash-panel-rows">${filters.map((filter) => `
              <li>
                <span class="fs-7 text-body-secondary" style="width:4.5rem">${escapeHtml(filter.facet)}</span>
                <span class="flex-grow-1">${escapeHtml(filter.label)}</span>
                <b class="tabular">${filter.count}</b>
              </li>`).join("")}</ul>`
        : nothing(win.counting_since, days, "filtrou o catálogo", "sliders-horizontal");
}

function renderCatalogue({ catalogue }) {
    const labels = {
        // null when the window reaches back before pieces were dated at all, and 0
        // is nothing to announce.
        products: (n) => (n === 1 ? "peça" : "peças")
            + (catalogue.added ? ` · ${plural(catalogue.added, "nova", "novas")}` : ""),
        color_sets: (n) => n === 1 ? "conjunto de cor" : "conjuntos de cor",
        collections: (n) => n === 1 ? "coleção" : "coleções",
        colors: (n) => n === 1 ? "cor" : "cores",
    };

    Object.entries(labels).forEach(([key, label]) => {
        const card = document.querySelector(`[data-stat="${key}"]`);
        card.querySelector("b").textContent = catalogue[key];
        card.querySelector("[data-stat-label]").textContent = label(catalogue[key]);
    });
}

function markWindow(days) {
    document.querySelectorAll("[data-days]").forEach((button) => {
        const on = Number(button.dataset.days) === days;
        button.classList.toggle("active", on);
        button.setAttribute("aria-pressed", String(on));
    });
}

// In place of the figures, with a way to ask again; the panels below stop pulsing.
function failed(days) {
    document.getElementById("totals").innerHTML = `
      <div class="col-12">
        <p class="dash-empty-inset mb-0"><span class="disc disc-sm disc-calm">${icon("triangle-alert")}</span>
          Não conseguimos abrir os números da loja. Veja se a internet está ligada.</p>
        <button class="btn btn-secondary mt-3" type="button" data-retry>Tentar outra vez</button>
      </div>`;
    ["most-viewed", "asked-colors", "top-filters"].forEach((id) => {
        document.getElementById(id).innerHTML = `<p class="text-body-secondary mb-0">—</p>`;
    });
    document.querySelector("#totals [data-retry]").addEventListener("click", () => load(days), { once: true });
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
        failed(days);
        return;
    }
    if (call !== latest) return;

    renderCatalogue(overview);
    renderTotals(overview, days);
    renderAskedColors(overview, days);
    renderTopFilters(overview, days);
    renderMostViewed(overview, days);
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
