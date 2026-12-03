import { API, request } from "../../core/api.js";
import { confirmDialog, formDialog, missing } from "../../core/modal.js";
import { escapeHtml } from "../../core/html.js";
import { nameTaken, rowMenu } from "../format.js";

// "Azul-marinho" and "Azul marinho" are one colour typed twice.
const sameName = (name) => name.normalize("NFD").replace(/[^a-z]/gi, "").toLowerCase();

/** For each colour that repeats another's name, the one it repeats. The copy no set uses is the one flagged. */
function repeats(colors, sets) {
    const used = new Set(sets.flatMap((set) => set.colors.map((c) => c.id)));
    const groups = new Map();
    colors.forEach((color) => {
        const key = sameName(color.name);
        groups.set(key, [...(groups.get(key) ?? []), color]);
    });
    const flagged = new Map();

    for (const group of groups.values()) {
        if (group.length < 2) continue;
        const spare = group.filter((c) => !used.has(c.id));
        const suspects = spare.length && spare.length < group.length ? spare : group.slice(1);
        suspects.forEach((color) => flagged.set(color.id, {
            original: group.find((c) => !suspects.includes(c)) ?? group[0],
            unused: !used.has(color.id),
        }));
    }
    return flagged;
}

export function colorList(colors, sets) {
    if (!colors.length) return `<p class="text-body-secondary fs-7 mt-2">Ainda não há cores.</p>`;

    const flagged = repeats(colors, sets);
    return `<ul class="dash-panel-rows">${colors.map((color) => {
        const flag = flagged.get(color.id);
        return `
          <li${flag ? ' class="is-flagged"' : ""}>
            <span class="dash-swatch" style="background:${escapeHtml(color.hex || "#CCCCCC")}"></span>
            <span class="flex-grow-1 fw-medium" data-color-name="${color.id}">${escapeHtml(color.name)}</span>
            ${rowMenu("color", color.id, color.name, { pencil: false, deleteLabel: "Apagar cor…" })}
            ${flag ? `<p class="dash-flag-note">Parece repetir «${escapeHtml(flag.original.name)}»${
                flag.unused ? " e não está em nenhum conjunto. Apague-a ou mude-lhe o nome."
                            : ". Mude-lhe o nome."}</p>` : ""}
          </li>`;
    }).join("")}</ul>`;
}

export function openColorForm({ color, after }) {
    formDialog({
        id: "editColorModal",
        body: `
          <form id="color-edit-form">
            <div class="mb-3">
              <label class="form-label" for="cf-name">Nome</label>
              <input class="form-control" id="cf-name" name="name" required maxlength="180" value="${escapeHtml(color.name)}">
            </div>
            <div class="d-flex align-items-center gap-3">
              <input class="dash-swatch-input" type="color" id="cf-hex"
                     value="${escapeHtml(color.hex || "#CCCCCC")}">
              <label class="form-label mb-0" for="cf-hex">Cor — toque no círculo para a mudar</label>
            </div>
          </form>`,
        submitLabel: "Guardar alterações",
        onSubmit: async (dialog) => {
            const name = dialog.querySelector("#cf-name").value.trim();
            if (!name) throw missing("name", "Falta o nome da cor.");
            try {
                return await request(API.colors.update(color.id), {
                    method: "PUT",
                    body: { name, hex: dialog.querySelector("#cf-hex").value },
                    fallback: "Não ficou guardado. O que escreveu continua aqui: tente outra vez daqui a pouco.",
                });
            } catch (error) {
                throw nameTaken(error, "uma cor");
            }
        },
        success: "Pronto, ficou guardado. A loja já mostra a versão nova.",
        after,
    });
}

export function openDeleteColor({ color, using, after }) {
    const warning = using.length
        ? `Sai ${using.length === 1 ? "do conjunto" : "dos conjuntos"}
           ${using.map((set) => `<strong>${escapeHtml(set.name)}</strong>`).join(", ")},
           que ${using.length === 1 ? "fica" : "ficam"} com menos uma cor.`
        : "Não está em nenhum conjunto, por isso nada mais muda.";

    confirmDialog({
        id: "deleteColorModal",
        title: "Apagar esta cor?",
        body: `<div class="dash-confirm-item">
                 <span class="dash-swatch" style="background:${escapeHtml(color.hex || "#CCCCCC")}"></span>
                 <span class="fw-bold">${escapeHtml(color.name)}</span>
               </div>
               <p class="text-body-secondary mb-0">${warning}</p>`,
        confirmLabel: "Apagar cor",
        onConfirm: () => request(API.colors.delete(color.id),
                                 { method: "DELETE", fallback: "Não conseguimos apagar. Tente outra vez daqui a pouco." }),
        success: "Cor apagada.",
        after,
    });
}
