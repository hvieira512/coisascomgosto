import { ColorSet } from "../core/color-set.js";
import { escapeHtml } from "../core/html.js";
import { StoreGallery } from "./gallery.js";
import { Track } from "./track.js";

// The page arrives drawn; this wires the choices, the gallery and the request.
(function () {
    const root = document.getElementById("product-detail");
    const product = JSON.parse(document.getElementById("product-data").textContent);
    const variants = product.variants;

    const variantOptions = document.getElementById("variant-options");
    const checked = variantOptions?.querySelector("input:checked");
    const chosen = { variant: checked ? variants[Number(checked.value)] : null, size: null };

    // "a e b", and with three "a, b e c", as the server writes its lists.
    const listFormat = new Intl.ListFormat("pt-PT");
    const list = (names) => listFormat.format(names);

    // The message says what is chosen, and the note under the button says
    // what the message will carry, so neither promises more than the other.
    function renderEnquiry() {
        const link = document.getElementById("enquiry-link");
        if (!link) return;

        const colour = chosen.variant?.color_set?.name;
        const size = chosen.size?.name;

        const parts = [`Olá! Vi no site a peça "${product.name}"`];
        if (colour) parts.push(`em ${colour}`);
        if (size) parts.push(`tamanho ${size}`);

        // The piece's own address, so the reply starts from the right photograph.
        const page = new URL(`/products/${product.id}`, location.origin);
        if (chosen.variant) page.searchParams.set("cor", chosen.variant.id);

        const base = link.getAttribute("href").split("?")[0];
        link.href = `${base}?text=${encodeURIComponent(`${parts.join(", ")}, e gostava de saber mais.\n${page}`)}`;

        const carried = ["a peça", colour ? "a cor" : null, size ? "o tamanho" : null].filter(Boolean);
        document.getElementById("enquiry-note").innerHTML = `
            <span class="d-none d-md-inline">Abre o WhatsApp com ${list(carried)} já ${size ? "escritos" : carried.length > 1 ? "escritas" : "escrita"}. Sem compromisso: perguntar não é encomendar.</span>
            <span class="enquiry-choice d-md-none">${colour ? ColorSet.dots(chosen.variant.color_set) : ""}${escapeHtml(colour ? [colour, size].filter(Boolean).join(" · ") : [product.name, size].filter(Boolean).join(" · "))}</span>`;
    }

    const gallery = StoreGallery.create(root, product, chosen.variant?.images ?? []);
    if (!chosen.variant?.images.length) gallery.render([], chosen.variant);

    // Pinned only while it fits, with the 1.5rem it sits below the top at; a
    // colour with more photographs grows the strip under it.
    const galleryColumn = root.querySelector(".gallery");
    const pin = () => galleryColumn.classList.toggle("is-pinned", galleryColumn.offsetHeight + 48 <= window.innerHeight);
    new ResizeObserver(pin).observe(galleryColumn);
    window.addEventListener("resize", pin);

    if (variantOptions) {
        // The wash is worked out in one place, the browser's, for the dashboard too.
        variantOptions.querySelectorAll(".variant-option").forEach((option, position) => {
            option.style.cssText = ColorSet.style(variants[position].color_set);
        });

        variantOptions.addEventListener("change", (event) => {
            chosen.variant = variants[Number(event.target.value)];
            // Replaced, not pushed: Back leaves the piece rather than stepping through its colours.
            const address = new URL(location.href);
            address.searchParams.set("cor", chosen.variant.id);
            history.replaceState(null, "", address);
            document.getElementById("variant-chosen").textContent = `· ${chosen.variant.color_set.name}`;
            renderEnquiry();
            gallery.render(chosen.variant.images, chosen.variant);
        });
    }

    document.getElementById("size-options")?.addEventListener("change", (event) => {
        chosen.size = product.sizes[Number(event.target.value)] ?? null;
        renderEnquiry();
    });

    document.getElementById("enquiry-link")?.addEventListener("click", () => {
        Track.enquiry({
            productId: product.id,
            variantId: chosen.variant?.id ?? null,
            sizeId: chosen.size?.id ?? null,
        });
    });

    // Drawn shown, so the row never grows; gone where the browser keeps the clipboard from pages (plain http).
    const copy = document.getElementById("copy-link");
    copy.hidden = !navigator.clipboard;
    if (navigator.clipboard) {
        copy.addEventListener("click", async () => {
            await navigator.clipboard.writeText(location.href);
            const status = document.getElementById("copy-link-status");
            const glyph = copy.querySelector("use");
            const link = glyph.getAttribute("href");
            copy.querySelector(".copy-link-label").textContent = "Ligação copiada";
            status.textContent = "Ligação copiada. Já a pode enviar a quem quiser.";
            copy.classList.add("is-copied");
            glyph.setAttribute("href", link.replace(/#.*$/, "#check"));
            setTimeout(() => {
                copy.querySelector(".copy-link-label").textContent = "Copiar ligação";
                status.textContent = "";
                copy.classList.remove("is-copied");
                glyph.setAttribute("href", link);
            }, 2000);
        });
    }

    // The catalogue keeps its filters in the address, so back to it means back to that address.
    const from = document.referrer ? new URL(document.referrer) : null;
    if (from?.origin === location.origin && from.pathname === "/products") {
        document.querySelector(".product-crumb .back-pill").href = from.pathname + from.search;
    }

    renderEnquiry();
    Track.view(product.id);
})();
