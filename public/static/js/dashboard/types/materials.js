import { API, list, request } from "../../core/api.js";
import { Notify } from "../../core/notify.js";
import { escapeHtml } from "../../core/html.js";
import { nameTaken, piecesCell, rowMenu } from "../format.js";
import { confirmDialog, formDialog, missing, submitting } from "../../core/modal.js";

export function mountMaterials() {
    const rows = document.getElementById("material-rows");
    const count = document.getElementById("material-count");
    const form = document.getElementById("material-form");

    async function load() {
        // The counts come from the products' facets, which count in SQL. A piece
        // made of two materials counts under both, so these add up to more than
        // the catalogue holds — the note under the panel says so.
        const [materials, facets] = await Promise.all([
            list(API.materials.list, "materials",
                 { fallback: "Não conseguimos abrir os materiais." }),
            request(API.products.facets, { fallback: "Não conseguimos contar as peças." }),
        ]);
        const pieces = new Map(
            (facets.materials ?? []).map((row) => [row.id, row.count])
        );

        rows.innerHTML = materials.length
            ? `<ul class="dash-panel-rows">${materials
                  .map((m) => `
                    <li>
                      <span class="flex-grow-1 fw-medium" data-material-name="${m.id}">${escapeHtml(m.name)}</span>
                      <span class="fs-7 text-body-secondary">${piecesCell(pieces.get(m.id) ?? 0)}</span>
                      ${rowMenu("material", m.id, m.name, { editLabel: "Mudar o nome", pencil: false })}
                    </li>`)
                  .join("")}</ul>`
            : `<p class="text-body-secondary fs-7 mt-2">Ainda não há materiais.</p>`;

        const spare = materials.filter((m) => !pieces.get(m.id)).length;
        count.textContent = spare
            ? `${materials.length} · ${spare} sem peças`
            : String(materials.length);
    }

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        const input = document.getElementById("material-name");
        const name = input.value.trim();
        if (!name) return;

        return submitting(event.submitter ?? event.target.querySelector("button"), async () => {
            try {
                await request(API.materials.create,
                              { method: "POST", body: { name }, fallback: "Não ficou guardado. O que escreveu continua aqui: tente outra vez daqui a pouco." });
            } catch (error) {
                throw nameTaken(error, "um material");
            }
            input.value = "";
            Notify.success("Material adicionado.");
            await load();
        });
    });

    rows.addEventListener("click", (event) => {
        const trigger = event.target.closest("[data-material-action]");
        if (!trigger) return;

        const { materialAction: action, materialId: id } = trigger.dataset;
        const current = document
            .querySelector(`[data-material-name="${id}"]`)
            .textContent.trim();

        if (action === "edit") {
            formDialog({
                id: "editMaterialModal",
                body: `
                  <form id="material-edit-form">
                    <label class="form-label" for="mf-name">Nome</label>
                    <input class="form-control" id="mf-name" name="name" required maxlength="180"
                           value="${escapeHtml(current)}">
                  </form>`,
                submitLabel: "Guardar",
                onSubmit: async (dialog) => {
                    const name = dialog.querySelector("#mf-name").value.trim();
                    if (!name) throw missing("name", "Falta o nome do material.");
                    try {
                        await request(API.materials.update(id),
                                      { method: "PUT", body: { name }, fallback: "Não ficou guardado. O que escreveu continua aqui: tente outra vez daqui a pouco." });
                    } catch (error) {
                        throw nameTaken(error, "um material");
                    }
                },
                success: "Pronto, ficou guardado. A loja já mostra a versão nova.",
                after: load,
            });
            return;
        }

        if (action === "delete") {
            confirmDialog({
                id: "deleteMaterialModal",
                title: "Apagar este material?",
                body: `<p class="mb-0">Apagar <strong>${escapeHtml(current)}</strong>. As peças feitas
                         dele deixam de o ter; as que também sejam feitas de outro material ficam com esse.</p>`,
                confirmLabel: "Apagar material",
                onConfirm: () => request(API.materials.delete(id),
                                         { method: "DELETE", fallback: "Não conseguimos apagar. Tente outra vez daqui a pouco." }),
                success: "Material apagado.",
                after: load,
            });
        }
    });

    return { load };
}
