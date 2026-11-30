import { escapeHtml } from "./html.js";

export const ColorSet = (function () {
    const MIN_CONTRAST = 7;
    const GROUND = [255, 255, 255];
    const WASH_ALPHA = 0.16;

    function rgb(hex) {
        const match = /^#?([0-9a-f]{6})$/i.exec(String(hex || "").trim());
        if (!match) return null;
        const value = parseInt(match[1], 16);
        return [(value >> 16) & 255, (value >> 8) & 255, value & 255];
    }

    function relativeLuminance([r, g, b]) {
        const channel = (c) => {
            const v = c / 255;
            return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
        };
        return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
    }

    function contrast(a, b) {
        const [hi, lo] = [relativeLuminance(a), relativeLuminance(b)].sort((x, y) => y - x);
        return (hi + 0.05) / (lo + 0.05);
    }

    const over = (channels, alpha, ground) =>
        channels.map((c, i) => c * alpha + ground[i] * (1 - alpha));

    function readable(channels, wash) {
        let current = channels;
        for (let i = 0; i < 40 && contrast(current, wash) < MIN_CONTRAST; i += 1) {
            current = current.map((c) => Math.round(c * 0.86));
        }
        return current;
    }

    // The colour a set is known by: its first that is not near-white, so
    // white-and-gold reads as gold. A set led by black or grey gets the
    // neutral wash.
    const isNeutral = ([r, g, b]) => Math.max(r, g, b) - Math.min(r, g, b) < 40;

    function style(colorSet) {
        const colours = (colorSet.colors || [])
            .map((c) => rgb(c.hex))
            .filter(Boolean);
        const identity = colours.find((c) => !(isNeutral(c) && relativeLuminance(c) > 0.8));
        if (!identity || isNeutral(identity)) return "--cs-bg:#E9E7E1;--cs-fg:#1D2A3A";

        const wash = over(identity, WASH_ALPHA, GROUND);
        const [tr, tg, tb] = readable(identity, wash);

        return `--cs-bg:rgb(${wash.map(Math.round).join(",")});` +
               `--cs-fg:rgb(${tr},${tg},${tb})`;
    }

    function dots(colorSet) {
        const colors = (colorSet.colors || []).filter((c) => c.hex);
        if (!colors.length) return "";

        const circles = colors
            .map((c) => `<span class="swatch" style="background:${escapeHtml(c.hex)}"></span>`)
            .join("");
        return `<span class="swatch-set">${circles}</span>`;
    }

    function badge(colorSet, extraClass = "") {
        if (!colorSet) return "";
        return `<span class="color-set-badge ${extraClass}"
                      title="${escapeHtml(colorSet.name)}"
                      style="${style(colorSet)}">${dots(colorSet)}<span class="color-set-name">${escapeHtml(colorSet.name)}</span></span>`;
    }

    return { badge, dots, style };
})();
