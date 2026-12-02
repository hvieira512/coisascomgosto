import { escapeHtml, icon } from "./html.js";

export const ProductPlaceholder = (function () {
    const DEFAULT_COLOR = "#4472C4";
    const DEFAULT_ICON = "gift";
    const HEX = /^#?([0-9a-f]{6})$/i;

    const iconFor = (product) => product.type?.icon || DEFAULT_ICON;

    function channels(hex) {
        const value = parseInt(HEX.exec(hex)[1], 16);
        return [(value >> 16) & 255, (value >> 8) & 255, value & 255];
    }

    function luminance(hex) {
        const [r, g, b] = channels(hex);
        return 0.299 * r + 0.587 * g + 0.114 * b;
    }

    // Only a hex the regex accepts is ever written into the style attribute.
    function colorFor(product, colorSet = null) {
        const set = colorSet || (product.variants || [])[0]?.color_set;
        const colors = (set?.colors || [])
            .map((c) => String(c.hex || "").trim())
            .filter((hex) => HEX.test(hex));

        if (!colors.length) return DEFAULT_COLOR;

        const darkest = colors.reduce((a, b) =>
            luminance(b) < luminance(a) ? b : a
        );
        return luminance(darkest) > 210 ? DEFAULT_COLOR : darkest;
    }

    function tint(hex, alpha) {
        const [r, g, b] = channels(hex);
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

    return { markup, house };
})();
