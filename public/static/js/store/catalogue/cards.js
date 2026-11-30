import { ColorSet } from "../../core/color-set.js";
import { ProductPlaceholder } from "../../core/placeholder.js";
import { escapeHtml, icon } from "../../core/html.js";

const colourways = (product) => product.variants.map((variant) => variant.color_set).filter(Boolean);

const moreColours = (rest, className = "") =>
    rest > 0 ? `<span class="color-set-count ${className}">+${rest} ${rest === 1 ? "cor" : "cores"}</span>` : "";

// One colourway named, the rest counted: a row of three pills wrapped to two
// lines and pushed the cards out of step.
function cardColourways(product) {
    const sets = colourways(product);
    if (!sets.length) return "";
    return `<span class="product-card-sets">${ColorSet.badge(sets[0])}${moreColours(sets.length - 1)}</span>`;
}

export function productCard(product) {
    const image = product.primary_image;
    const media = image
        ? `<img src="${escapeHtml(image.url)}"
                alt="${escapeHtml(image.alt || product.name)}" width="720" height="720" loading="lazy">`
        : ProductPlaceholder.markup(product);

    return `
      <div class="col">
        <a class="photo-card product-card h-100" href="/products/${product.id}">
          <span class="photo-card-media">${media}</span>
          <span class="photo-card-name product-card-line">${escapeHtml(product.name)}</span>
          ${product.type?.name ? `<span class="photo-card-sub product-card-type">${escapeHtml(product.type.name)}</span>` : ""}
          ${cardColourways(product)}
        </a>
      </div>`;
}

// A phone has room for one pill and the count; from lg every colourway shows.
function rowColourways(product) {
    const sets = colourways(product);
    if (!sets.length) return "";
    return `<span class="product-row-sets">${sets.map((set) => ColorSet.badge(set)).join("")}${moreColours(sets.length - 1, "d-lg-none")}</span>`;
}

export function productRow(product) {
    const image = product.primary_image;
    const thumb = image
        ? `<img class="list-row-thumb" src="${escapeHtml(image.url)}" alt="" width="96" height="96" loading="lazy">`
        : `<span class="list-row-thumb" aria-hidden="true">${ProductPlaceholder.markup(product)}</span>`;
    const facts = [
        product.type?.name,
        product.materials.map((material) => material.name).join(", "),
        product.sizes.map((size) => size.name).join(", "),
    ].filter(Boolean).join(" · ");

    return `
      <a class="list-row product-row" href="/products/${product.id}">
        ${thumb}
        <span class="list-row-body">
          <span class="list-row-title product-card-line">${escapeHtml(product.name)}</span>
          ${facts ? `<span class="list-row-sub">${escapeHtml(facts)}</span>` : ""}
          ${rowColourways(product)}
        </span>
        ${icon("chevron-right")}
      </a>`;
}

// The skeletons wear the real cards' classes, so they take the same room.
export const cardSkeleton = `
      <div class="col" aria-hidden="true">
        <div class="photo-card product-card product-skeleton placeholder-glow h-100">
          <span class="photo-card-media placeholder"></span>
          <span class="photo-card-name"><span class="placeholder col-8"></span></span>
          <span class="photo-card-sub product-card-type"><span class="placeholder col-4"></span></span>
          <span class="product-card-sets"><span class="placeholder skeleton-pill"></span></span>
        </div>
      </div>`;

export const rowSkeleton = `
      <div class="list-row product-row product-skeleton placeholder-glow" aria-hidden="true">
        <span class="list-row-thumb placeholder"></span>
        <span class="list-row-body">
          <span class="list-row-title"><span class="placeholder col-6"></span></span>
          <span class="list-row-sub"><span class="placeholder col-8"></span></span>
          <span class="product-row-sets"><span class="placeholder skeleton-pill"></span></span>
        </span>
      </div>`;
