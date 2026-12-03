import { API, list, request } from "../../core/api.js";
import { escapeHtml } from "../../core/html.js";
import { onAddByName, onRowClick, piecesCell, rowMenu, save } from "../format.js";
import { confirmDialog, formDialog, missing } from "../../core/modal.js";

export function mountMaterials() {
    const rows = document.getElementById("material-rows");
    const count = document.getElementById("material-count");
    let materials = [];

    async function load() {
        // The counts come from the products' facets, which count in SQL. A piece
        // made of two materials counts under both, so these add up to more than
        // the catalogue holds — the note under the panel says so.
        let facets;
        [materials, facets] = await Promise.all([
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
                      <span class="flex-grow-1 fw-medium">${escapeHtml(m.name)}</span>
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

    onAddByName(document.getElementById("material-form"),
                { endpoints: API.materials, what: "um material", success: "Material adicionado.", after: load });

    const nameOf = (id) => materials.find((m) => m.id === Number(id))?.name ?? "";

    onRowClick(rows, "material", {
        edit: (id) => formDialog({
            id: "formModal",
            title: "Mudar o nome do material",
            body: `
              <form id="material-edit-form">
                <label class="form-label" for="mf-name">Nome</label>
                <input class="form-control" id="mf-name" name="name" required maxlength="180"
                       value="${escapeHtml(nameOf(id))}">
              </form>`,
            submitLabel: "Guardar",
            onSubmit: (dialog) => {
                const name = dialog.querySelector("#mf-name").value.trim();
                if (!name) throw missing("name", "Falta o nome do material.");
                return save(API.materials, id, { name }, "um material");
            },
            after: load,
        }),
        delete: (id) => confirmDialog({
            id: "confirmModal",
            title: "Apagar este material?",
            body: `<p class="mb-0">Apagar <strong>${escapeHtml(nameOf(id))}</strong>. As peças feitas
                     dele deixam de o ter; as que também sejam feitas de outro material ficam com esse.</p>`,
            confirmLabel: "Apagar material",
            onConfirm: () => request(API.materials.delete(id), { method: "DELETE" }),
            success: "Material apagado.",
            after: load,
        }),
    });

    return { load };
}
