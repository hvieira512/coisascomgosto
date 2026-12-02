import { API, request } from "../../core/api.js";
import { ColorSet } from "../../core/color-set.js";
import { Notify } from "../../core/notify.js";
import { allImages, removeImage, uploadImage } from "./images.js";
import {
    addVariant, addVariants, removeVariant, variantChoiceStep, variantsPanel,
    wireVariantChoice, wireVariantPhotos,
} from "./variants.js";
import { reference } from "./reference.js";
import {
    bodyOf, close, confirmDialog, confirmItem, done, footOf, head, modal, open, submitting,
} from "../../core/modal.js";
import { escapeHtml, icon } from "../../core/html.js";
import { onRowClick, plural, thumb } from "../format.js";
import { fetchProducts } from "./fetch.js";
import { mountFilters } from "./filters.js";
import { newProductStep, productForm, submitProductForm, validateIdentity } from "./form.js";
import { stepDialog } from "../../core/steps.js";

const getProduct = (id) =>
    request(API.products.get(id), { fallback: "Peça não encontrada." });

async function openCreate() {
    const { colorSets, types } = await reference();
    let chosenColorSets = () => [];

    stepDialog({
        id: "newProductModal",
        body: (await newProductStep()) + variantChoiceStep(colorSets),
        titles: ["A peça", "Cores"],
        headings: ["Nova peça", "Em que cores se faz?"],
        validate: [validateIdentity, validateIdentity],
        finishLabel: "Criar peça",
        afterRender: (root) => {
            chosenColorSets = wireVariantChoice(root);
        },
        onShow: (index, root) => {
            const summary = root.querySelector("[data-step-summary]");
            if (index !== 1 || !summary) return;
            const type = types.find((t) => String(t.id) === root.querySelector("#pf-type").value);
            summary.textContent = [root.querySelector("#pf-name").value.trim(), type?.name]
                .filter(Boolean).join(" · ");
        },
        // Nothing is saved before this: Cancelar on either step leaves no piece behind.
        onFinish: async (root) => {
            const picks = chosenColorSets();
            const id = await submitProductForm(root);
            await addVariants(id, picks);
            return { id, withColours: picks.length > 0 };
        },
        success: "Peça criada. Já aparece no catálogo; junte-lhe cores e fotografias quando puder.",
        after: async ({ id, withColours }) => {
            await fetchProducts();
            await openEdit(id, withColours ? "variants" : "details");
        },
    });
}

const tab = (key, label, active) => `
    <li class="nav-item" role="presentation" data-tab="${key}">
      <button class="nav-link${active ? " active" : ""}" data-bs-toggle="tab" type="button"
              data-bs-target="#edit-pane-${key}" role="tab" aria-controls="edit-pane-${key}"
              aria-selected="${active}">${label}</button>
    </li>`;

const heading = (product) => head("editProductModal", {
    title: product.name,
    eyebrow: `Editar peça · ${escapeHtml(product.type.name)}`,
    lead: thumb(product, ""),
});

// Colour and photo changes save at once but the list is redrawn only when the editor closes.
let listStale = false;
modal("editProductModal").addEventListener("hidden.bs.modal", () => {
    if (!listStale) return;
    listStale = false;
    fetchProducts().catch(failed);
});

async function openEdit(id, showing = "details", focus) {
    const product = await getProduct(id);
    const onVariants = showing === "variants";

    heading(product);

    bodyOf("editProductModal").innerHTML = `
        <ul class="nav nav-pills dash-periods d-inline-flex mb-3" id="edit-tabs" role="tablist">
          ${tab("details", "Detalhes", !onVariants)}
          ${tab("variants", `<span class="d-none d-sm-inline">Cores e fotografias</span><span class="d-sm-none">Cores e fotos</span>
              <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis" data-variant-count>${product.variants.length}</span>`, onVariants)}
        </ul>
        <div class="tab-content">
          <div class="tab-pane fade${onVariants ? "" : " show active"}" id="edit-pane-details" role="tabpanel"
               data-panel="details">${await productForm(product)}</div>
          <div class="tab-pane fade${onVariants ? " show active" : ""}" id="edit-pane-variants" role="tabpanel"
               data-panel="variants">${await variantsPanel(product)}</div>
        </div>`;

    footOf("editProductModal").innerHTML = `
        <button class="btn btn-link text-danger me-auto" type="button" data-for="details" id="edit-delete">
          ${icon("trash-2")}Apagar peça…</button>
        <button class="btn btn-primary" type="button" data-for="details" id="edit-submit">Guardar alterações</button>
        <span class="dash-save-state" data-for="variants" id="edit-state" role="status">
          <span class="disc">${icon("check", "icon-sm")}</span>
          <span data-state-text>${SAVED}</span>
        </span>
        <button class="btn btn-primary" type="button" data-for="variants" data-bs-dismiss="modal">Concluído</button>`;

    open("editProductModal", { focus });
    wireEditTabs(onVariants ? "variants" : "details");
    wireVariantPanel(product);

    document.getElementById("edit-submit").onclick = (event) =>
        submitting(event.currentTarget, async () => {
            await submitProductForm(modal("editProductModal"));
            listStale = true;
            await done(document.getElementById("edit-submit"));
            await close("editProductModal");
            Notify.success("Pronto, ficou guardado. A loja já mostra a versão nova.");
        });

    document.getElementById("edit-delete").onclick = async () => {
        await close("editProductModal");
        openDelete(product.id).catch((e) => Notify.error(e.message));
    };
}

function wireEditTabs(showing) {
    const root = modal("editProductModal");
    const footer = (key) => root.querySelectorAll(".modal-footer [data-for]").forEach((part) => {
        part.hidden = part.dataset.for !== key;
    });

    root.querySelectorAll('#edit-tabs [data-bs-toggle="tab"]').forEach((button) => {
        button.addEventListener("shown.bs.tab", () => footer(button.closest("[data-tab]").dataset.tab));
    });
    footer(showing);
}

/* Colours and photographs save the moment they change, so the footer says so
   rather than offering a Guardar that would do nothing. */
const SAVED = "Tudo guardado. Cores e fotografias guardam-se no momento.";

function saving(text = "A guardar…") {
    const state = document.querySelector("#edit-state [data-state-text]");
    if (state) state.textContent = text;
}

/** Redraws only the colours pane, so the Detalhes tab keeps what is typed and focus lands back where it was. */
async function changed(productId, message, focus) {
    listStale = true;
    const product = await getProduct(productId);
    heading(product);
    document.getElementById("edit-pane-variants").innerHTML = await variantsPanel(product);
    modal("editProductModal").querySelector("[data-variant-count]").textContent = product.variants.length;
    wireVariantPanel(product);
    saving(SAVED);
    Notify.success(message);
    document.querySelector(focus)?.focus();
}

/* A second modal can't sit over the editor (each traps focus), so the editor
   steps aside for the confirm and comes back on the colours tab either way. */
async function confirmOverEditor(product, { focus, ...dialog }) {
    await close("editProductModal");
    modal("deleteProductModal").addEventListener("hidden.bs.modal",
        () => openEdit(product.id, "variants", focus).catch(failed), { once: true });
    confirmDialog({
        id: "deleteProductModal",
        ...dialog,
        onConfirm: async () => {
            await dialog.onConfirm();
            listStale = true;
        },
    });
}

function wireVariantPanel(product) {
    document.getElementById("add-variant").onclick = (event) =>
        submitting(event.currentTarget, async () => {
            saving();
            let variant;
            try {
                variant = await addVariant(product.id, document.getElementById("variant-picker").value);
            } catch (error) {
                saving("Não ficou guardado.");
                throw error;
            }
            // Its photographs are what comes next.
            await changed(product.id, "Conjunto juntado.", `[data-variant-photos="${variant.id}"] input[type="file"]`);
        });

    document.querySelectorAll("[data-remove-variant]").forEach((button) => {
        button.onclick = () => {
            const removing = product.variants.find(
                (variant) => String(variant.id) === button.dataset.removeVariant
            );
            const photos = removing.images?.length ?? 0;

            confirmOverEditor(product, {
                title: `Tirar ${removing.color_set.name} desta peça?`,
                body: `
                    ${confirmItem(ColorSet.badge(removing.color_set), escapeHtml(product.name))}
                    ${photos ? `<p class="text-body-secondary mb-0">${plural(photos, "fotografia desta cor", "fotografias desta cor")}
                      também ${photos === 1 ? "desaparece" : "desaparecem"}.</p>` : ""}`,
                confirmLabel: "Tirar",
                onConfirm: () => removeVariant(product.id, removing.id),
                success: "Conjunto tirado.",
                focus: "#variant-picker",
            });
        };
    });

    wireVariantPhotos(product, {
        onUpload: async (variant, files) => {
            saving();
            try {
                for (const file of files) {
                    await uploadImage(product.id, { file, variantId: variant.id, alt: product.name });
                }
            } catch (error) {
                saving("Não ficou guardado.");
                throw error;
            }
            await changed(product.id, files.length === 1 ? "Fotografia adicionada." : "Fotografias adicionadas.",
                          `[data-variant-photos="${variant.id}"] input[type="file"]`);
        },
        onRemove: (variant, image) => {
            confirmOverEditor(product, {
                title: "Remover esta fotografia?",
                body: confirmItem(`<img src="${escapeHtml(image.url)}" alt="">`,
                                  escapeHtml(product.name), escapeHtml(variant.color_set.name)),
                confirmLabel: "Remover",
                onConfirm: () => removeImage(product.id, image.id),
                success: "Fotografia removida.",
                focus: `[data-variant-photos="${variant.id}"] .photo-slot`,
            });
            return false;
        },
    });
}

async function openDelete(id) {
    const product = await getProduct(id);
    const colours = product.variants.length;
    const photos = allImages(product).length;

    confirmDialog({
        id: "deleteProductModal",
        title: "Apagar esta peça?",
        body: `
            ${confirmItem(thumb(product, ""), escapeHtml(product.name),
                `${plural(colours, "conjunto de cor", "conjuntos de cor")} · ${plural(photos, "fotografia", "fotografias")}`)}
            <p class="text-body-secondary mb-0">Sai da loja de imediato, com as ${plural(colours, "cor", "cores")} e as
              ${plural(photos, "fotografia", "fotografias")}. Depois não há forma de a recuperar.</p>`,
        confirmLabel: "Apagar peça",
        onConfirm: () => request(API.products.delete(id),
                               { method: "DELETE", fallback: "Não conseguimos apagar. Tente outra vez daqui a pouco." }),
        success: "A peça saiu da loja.",
        after: () => fetchProducts(),
    });
}

const failed = (error) => Notify.error(error.message);

onRowClick(document.getElementById("product-list"), "product", {
    edit: (id) => openEdit(id).catch(failed),
    delete: (id) => openDelete(id).catch(failed),
});

document.getElementById("new-product")?.addEventListener("click", () => openCreate().catch(failed));

mountFilters(fetchProducts).then(() => fetchProducts());
