import { ColorSet } from "../../core/color-set.js";
import { ProductPlaceholder } from "../../core/placeholder.js";
import { escapeHtml } from "../../core/html.js";

// One colourway named, the rest counted: a row of three pills wrapped to two
// lines and pushed the cards out of step.
function renderColourways(product) {
    const sets = product.variants.map((variant) => variant.color_set).filter(Boolean);
    if (!sets.length) return "";

    const rest = sets.length - 1;
    const more = rest > 0 ? `<span class="color-set-count">+${rest} ${rest === 1 ? "cor" : "cores"}</span>` : "";

    return `<span class="product-card-sets">${ColorSet.badge(sets[0])}${more}</span>`;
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
          ${renderColourways(product)}
        </a>
      </div>`;
}

export const cardSkeleton = `
      <div class="col placeholder-glow" aria-hidden="true">
        <span class="placeholder placeholder-tile"></span>
        <span class="placeholder d-block col-9 mt-3"></span>
        <span class="placeholder d-block col-5 mt-2"></span>
      </div>`;
