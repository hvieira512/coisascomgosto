import { API, request } from "../../core/api.js";
import { ColorSet } from "../../core/color-set.js";
import { PhotoPicker } from "../../core/photo-picker.js";
import { escapeHtml, icon } from "../../core/html.js";
import { plural } from "../format.js";
import { picked, wirePicks } from "../picks.js";
import { reference } from "./reference.js";

/** Nova peça's second step: the colour sets as toggles, all optional. */
export function variantChoiceStep(colorSets) {
    if (!colorSets.length) {
        return `
          <div data-step="variants">
            <p class="text-body-secondary mb-3" data-step-summary></p>
            <p class="text-body-secondary">Ainda não há conjuntos de cores. Crie-os em
              <a href="/dashboard/colors">Cores</a> e junte-os depois a esta peça.</p>
          </div>`;
    }

    return `
      <div data-step="variants">
        <p class="text-body-secondary mb-3" data-step-summary></p>
        <div class="d-flex flex-wrap gap-2" id="variant-choices">
          ${colorSets.map((set) => `
            <button type="button" class="variant-choice" data-pick="${set.id}"
                    aria-pressed="false">${ColorSet.badge(set)}${icon("check")}</button>`).join("")}
        </div>
        <p class="help mt-3 mb-0" id="variant-chosen" aria-live="polite">Opcional — pode juntá-los mais tarde.</p>
      </div>`;
}

export function wireVariantChoice(root) {
    const choices = root.querySelector("#variant-choices");
    if (!choices) return () => [];

    wirePicks(choices);
    choices.addEventListener("click", () => {
        const n = picked(choices).length;
        root.querySelector("#variant-chosen").textContent = n
            ? `${plural(n, "escolhido", "escolhidos")}. Opcional — pode juntá-los mais tarde.`
            : "Opcional — pode juntá-los mais tarde.";
    });

    return () => picked(choices);
}

export function wireVariantPhotos(product, { onUpload, onRemove }) {
    product.variants.forEach((variant) => {
        const host = document.querySelector(`[data-variant-photos="${variant.id}"]`);
        if (!host) return;

        PhotoPicker.mount(host, {
            multiple: true,
            hint: "Arraste, escolha ou tire",
            initial: (variant.images || []).map((image) => ({
                id: image.id,
                url: image.url,
            })),
            onAdd: (files) => onUpload(variant, files),
            onRemoveStored: (image) => onRemove(variant, image),
        });
    });
}

const photoState = (variant) => {
    const n = (variant.images ?? []).length;
    return n
        ? `<span class="fs-7 text-body-secondary">${plural(n, "fotografia", "fotografias")}</span>`
        : `<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">${icon("image-off")}Sem fotografia</span>`;
};

/** The editor's "Cores e fotografias": a card per colour set, its photographs, and a way to add another set. */
export async function variantsPanel(product) {
    const { colorSets } = await reference();
    const used = new Set(product.variants.map((v) => v.color_set.id));
    const available = colorSets.filter((cs) => !used.has(cs.id));

    const cards = product.variants.length
        ? product.variants.map((v) => `
            <div class="variant-card" data-variant-block="${v.id}">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                ${ColorSet.badge(v.color_set)}
                ${photoState(v)}
                <button class="btn btn-sm btn-ghost ms-auto" type="button" data-remove-variant="${v.id}">
                  ${icon("x")}Tirar ${escapeHtml(v.color_set.name)}
                </button>
              </div>
              <div data-variant-photos="${v.id}"></div>
            </div>`).join("")
        : `<p class="text-body-secondary">Ainda sem cores. Junte uma abaixo — as fotografias são de uma cor.</p>`;

    return `
      <p class="text-body-secondary fs-7">Cada conjunto de cor tem as suas fotografias. A primeira de
        cada um é a que a loja mostra quando esse conjunto é escolhido.</p>
      <div id="variant-rows">${cards}</div>
      <div class="variant-add">
        <label class="form-label" for="variant-picker">Juntar outro conjunto de cor</label>
        <div class="d-flex flex-wrap gap-2">
          <select class="form-select flex-grow-1 w-auto" id="variant-picker"${available.length ? "" : " disabled"}>
            ${available.length
                ? `<option value="">Escolha um conjunto…</option>`
                  + available.map((cs) => `<option value="${cs.id}">${escapeHtml(cs.name)}</option>`).join("")
                : `<option>Todos os conjuntos já estão nesta peça</option>`}
          </select>
          <button class="btn btn-secondary" type="button" id="add-variant"${available.length ? "" : " disabled"}>
            ${icon("plus")}Juntar
          </button>
        </div>
      </div>`;
}

export async function addVariant(productId, colorSetId) {
    if (!colorSetId) throw new Error("Escolha um conjunto.");
    return request(API.products.variants(productId), {
        method: "POST",
        body: { color_set_id: Number(colorSetId) },
        fallback: "Não conseguimos juntar o conjunto. Tente outra vez daqui a pouco.",
    });
}

export async function addVariants(productId, colorSetIds) {
    for (const colorSetId of colorSetIds) {
        try {
            await addVariant(productId, colorSetId);
        } catch (error) {
            if (error.status !== 409) throw error;
        }
    }
}

export async function removeVariant(productId, variantId) {
    await request(API.products.variant(productId, variantId), {
        method: "DELETE",
        fallback: "Não conseguimos tirar o conjunto. Tente outra vez daqui a pouco.",
    });
}
