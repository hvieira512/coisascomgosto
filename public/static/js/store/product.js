import { API, request } from "../core/api.js";
import { ColorSet } from "../core/color-set.js";
import { StoreGallery } from "./gallery.js";
import { Track } from "./track.js";
import { escapeHtml, icon } from "../core/html.js";

(function () {
    const root = document.getElementById("product-detail");
    const errorNotice = document.getElementById("detail-error");
    const productId = root.dataset.productId;

    let gallery;
    const chosen = { variant: null, size: null };

    const count = (n, one, many) => `${n} ${n === 1 ? one : many}`;

    // "Madeira e pasta de modelar", and with three "a, b e c" — a string of
    // "e"s reads as a list nobody finished writing.
    const list = (names) => names.length > 2
        ? `${names.slice(0, -1).join(", ")} e ${names.at(-1)}`
        : names.join(" e ");

    const links = (items, href) => {
        const anchors = items.map((item) => `<a href="${href(item)}">${escapeHtml(item.name)}</a>`);
        return anchors.length > 2
            ? `${anchors.slice(0, -1).join(", ")} e ${anchors.at(-1)}`
            : anchors.join(" e ");
    };

    function renderSummary(product) {
        const materials = (product.materials ?? []).map((m) => m.name);
        const sizes = product.sizes?.length ?? 0;
        const sets = product.variants?.length ?? 0;

        document.getElementById("product-summary").textContent = [
            materials.length ? list(materials) : null,
            sizes ? count(sizes, "tamanho", "tamanhos") : null,
            sets ? count(sets, "conjunto de cores", "conjuntos de cores") : null,
            "Preço sob consulta",
        ].filter(Boolean).join(" · ");
    }

    function renderMeta(product) {
        const rows = [];

        const materials = (product.materials ?? []).map((m) => escapeHtml(m.name));
        if (materials.length) {
            rows.push([materials.length === 1 ? "Material" : "Materiais", list(materials)]);
        }
        if (product.type) {
            rows.push(["Tipo", links([product.type], (t) => `/products?type_id=${t.id}&all=1`)]);
        }
        const collections = product.collections ?? [];
        if (collections.length) {
            rows.push([
                collections.length === 1 ? "Colecção" : "Colecções",
                links(collections, (c) => `/products?collection_id=${c.id}`),
            ]);
        }
        if (product.default_size) rows.push(["Tamanho base", escapeHtml(product.default_size.name)]);

        document.getElementById("product-meta").innerHTML = rows
            .map(([label, value]) => `
                <div class="spec-row">
                  <dt>${escapeHtml(label)}</dt>
                  <dd class="mb-0">${value}</dd>
                </div>`)
            .join("");
    }

    // The message says what is chosen, and the note under the button says
    // what the message will carry, so neither promises more than the other.
    function renderEnquiry(product) {
        const link = document.getElementById("enquiry-link");
        if (!link) return;

        const colour = chosen.variant?.color_set?.name;
        const size = chosen.size?.name;

        const parts = [`Olá! Gostaria de saber mais sobre "${product.name}"`];
        if (colour) parts.push(`em ${colour}`);
        if (size) parts.push(`tamanho ${size}`);

        const base = link.getAttribute("href").split("?")[0];
        link.href = `${base}?text=${encodeURIComponent(`${parts.join(", ")}.`)}`;

        const note = document.getElementById("enquiry-note");
        const carried = ["a peça", colour ? "a cor" : null, size ? "o tamanho" : null].filter(Boolean);
        note.innerHTML = `
            <span class="d-none d-lg-inline">Abre o WhatsApp com ${list(carried)} já ${size ? "escritos" : carried.length > 1 ? "escritas" : "escrita"}.</span>
            <span class="d-lg-none">${escapeHtml([product.name, colour, size].filter(Boolean).join(" · "))}</span>`;
    }

    function wireEnquiryTracking(product) {
        const link = document.getElementById("enquiry-link");
        if (!link) return;

        link.addEventListener("click", () => {
            Track.enquiry({
                productId: product.id,
                variantId: chosen.variant?.id ?? null,
                sizeId: chosen.size?.id ?? null,
            });
        });
    }

    function renderSizes(product) {
        const block = document.getElementById("sizes-block");
        const options = document.getElementById("size-options");

        if (!product.sizes?.length) return;

        block.hidden = false;
        options.innerHTML = product.sizes
            .map((size, position) => `
                <label class="segment">
                  <input class="visually-hidden" type="radio" name="size" value="${position}"
                         data-size="${escapeHtml(size.name)}">
                  ${escapeHtml(size.name)}
                </label>`)
            .join("");

        options.addEventListener("change", (event) => {
            chosen.size = product.sizes[Number(event.target.value)] ?? null;
            renderEnquiry(product);
        });
    }

    function renderVariants(product, activeIndex) {
        const block = document.getElementById("variants-block");
        const options = document.getElementById("variant-options");

        if (!product.variants?.length) return;

        block.hidden = false;
        options.innerHTML = product.variants
            .map((variant, position) => `
              <label class="variant-option" title="${escapeHtml(variant.color_set?.name ?? "")}"
                     style="${ColorSet.style(variant.color_set ?? {})}">
                <input class="visually-hidden" type="radio" name="color-set" value="${position}"
                       ${position === activeIndex ? "checked" : ""}>
                ${ColorSet.dots(variant.color_set ?? {})}
                <span>${escapeHtml(variant.color_set?.name ?? "")}</span>
                ${icon("check", "variant-check")}
              </label>`)
            .join("");
        nameChosen(product, activeIndex);

        options.addEventListener("change", (event) => selectVariant(product, Number(event.target.value)));
    }

    function nameChosen(product, index) {
        const name = product.variants?.[index]?.color_set?.name;
        document.getElementById("variant-chosen").textContent = name ? `· ${name}` : "";
    }

    function selectVariant(product, index) {
        const variant = product.variants?.[index];
        if (!variant) return;

        nameChosen(product, index);
        chosen.variant = variant;
        renderEnquiry(product);
        gallery.render(variant.images || [], variant);
    }

    // The catalogue keeps its filters in the address, so back to it means back to that address.
    const from = document.referrer ? new URL(document.referrer) : null;
    if (from?.origin === location.origin && from.pathname === "/products") {
        document.querySelector(".product-crumb .back-pill").href = from.pathname + from.search;
    }

    (async function init() {
        let product;
        try {
            product = await request(API.products.get(productId));
        } catch (error) {
            root.hidden = true;
            errorNotice.hidden = false;
            document.getElementById("crumb-name").textContent = "";
            return;
        }

        root.querySelector("[data-skeleton]").remove();
        document.title = `${product.name} · Coisas com Gosto`;
        document.getElementById("crumb-name").textContent = product.name;
        document.getElementById("product-name").textContent = product.name;
        document.getElementById("product-type").textContent = product.type?.name ?? "";
        const description = document.getElementById("product-description");
        description.textContent = product.description || "";
        description.hidden = !product.description;

        gallery = StoreGallery.create(root, product);

        const variants = product.variants || [];
        const photographed = variants.findIndex((v) => v.images?.length);
        const activeIndex = photographed === -1 ? 0 : photographed;

        chosen.variant = variants[activeIndex] ?? null;

        Track.view(product.id);
        wireEnquiryTracking(product);

        renderSummary(product);
        renderMeta(product);
        renderVariants(product, activeIndex);
        renderSizes(product);
        renderEnquiry(product);

        gallery.render(variants[activeIndex]?.images || [], variants[activeIndex]);
    })();
})();
