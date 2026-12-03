import { escapeHtml, icon } from "./html.js";
import { relativeLuminance, rgb } from "./color-set.js";

const DEFAULT_COLOR = "#4472C4";
const DEFAULT_ICON = "gift";
// About a grey of 210: anything lighter would wash out on the paper.
const TOO_LIGHT = 0.64;

const iconFor = (product) => product.type?.icon || DEFAULT_ICON;
const luminance = (hex) => relativeLuminance(rgb(hex));

// Only a hex rgb() accepts is ever written into the style attribute.
function colorFor(product, colorSet = null) {
    const set = colorSet || (product.variants || [])[0]?.color_set;
    const colors = (set?.colors || [])
        .map((c) => String(c.hex || "").trim())
        .filter(rgb);

    if (!colors.length) return DEFAULT_COLOR;

    const darkest = colors.reduce((a, b) => luminance(b) < luminance(a) ? b : a);
    return luminance(darkest) > TOO_LIGHT ? DEFAULT_COLOR : darkest;
}

function tint(hex, alpha) {
    const [r, g, b] = rgb(hex);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
}

function markup(product, extraClass = "", colorSet = null) {
    const color = colorFor(product, colorSet);
    const subject = colorSet
        ? `${product.name} em ${colorSet.name}`
        : product.name;

    return `
      <div class="product-placeholder ${extraClass}"
           style="--ph-color:${color};
                  --ph-wash:${tint(color, 0.1)};
                  --ph-circle:${tint(color, 0.18)}"
           role="img"
           aria-label="${escapeHtml(subject)} — sem fotografia">
        <span class="disc product-placeholder-circle">
          ${icon(iconFor(product))}
        </span>
      </div>`;
}

// The catalogue's: the house calm blue rather than the colourway's wash,
// and a word saying the photograph is still to come.
function house(product) {
    return `
      <div class="product-placeholder product-placeholder--house"
           role="img" aria-label="${escapeHtml(product.name)} — sem fotografia">
        <span class="disc product-placeholder-circle">${icon(iconFor(product))}</span>
        <span class="product-placeholder-note">Fotografia em breve</span>
      </div>`;
}

export const ProductPlaceholder = { markup, house };
