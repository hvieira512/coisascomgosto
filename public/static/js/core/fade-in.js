/*
 * Photographs marked .fade-in show once they have loaded, fading in over the
 * calm blue rather than arriving in stripes. Without this script they simply
 * show: the hiding rule needs the class it puts on <html>.
 */
const reveal = (img) => {
    if (img.complete) {
        img.classList.add("is-loaded");
        return;
    }
    const shown = () => img.classList.add("is-loaded");
    img.addEventListener("load", shown, { once: true });
    img.addEventListener("error", shown, { once: true });
};

const scan = (root) => root.querySelectorAll("img.fade-in:not(.is-loaded)").forEach(reveal);

document.documentElement.classList.add("js-fade");
scan(document);

// The catalogue and the gallery draw theirs later.
new MutationObserver((records) => {
    for (const record of records) {
        for (const node of record.addedNodes) {
            if (node.nodeType !== Node.ELEMENT_NODE) continue;
            if (node.matches("img.fade-in")) reveal(node);
            else scan(node);
        }
    }
}).observe(document.body, { childList: true, subtree: true });
