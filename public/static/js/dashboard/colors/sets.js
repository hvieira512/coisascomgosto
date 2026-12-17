import { API, request } from "../../core/api.js";
import { ColorSet, NO_HEX } from "../../core/color-set.js";
import { blockedDialog, confirmDialog, formDialog, missing } from "../../core/modal.js";
import { escapeHtml } from "../../core/html.js";
import { choiceChip, piecesCell, plural, rowMenu, save } from "../format.js";

export function setRow(set, pieces) {
    const collections = (set.collections ?? []).map((c) => escapeHtml(c.name)).join(" · ");

    return `
      <tr data-set-id="${set.id}">
        <td>${ColorSet.badge(set)}</td>
        <td class="dash-row-cell">${collections || "Em nenhuma coleção"}</td>
        <td class="dash-row-cell text-body">${piecesCell(pieces)}</td>
        <td class="dash-row-end">${rowMenu("set", set.id, set.name, { deleteLabel: "Apagar conjunto…" })}</td>
      </tr>`;
}

function setForm(set, colors, collections) {
    const mine = new Set((set?.collections ?? []).map((c) => c.id));
    const used = new Set((set?.colors ?? []).map((c) => c.id));
    const swatch = (color) => `<span class="swatch" style="background:${escapeHtml(color.hex || NO_HEX)}"></span>`;

    return `
    <form id="set-form" data-set-id="${set?.id ?? ""}">
      <div class="mb-3">
        <label class="form-label" for="sf-name">Nome</label>
        <input class="form-control" id="sf-name" name="name" required maxlength="120"
               value="${escapeHtml(set?.name ?? "")}" placeholder="Branco e Dourado">
      </div>

      <fieldset class="mb-3">
        <legend class="form-label">Cores</legend>
        <div class="choice-chips" id="sf-colors">
          ${colors.map((c) => choiceChip("color_ids", c.id, c.name, used.has(c.id), swatch(c))).join("")
            || `<p class="help">Adicione cores primeiro.</p>`}
        </div>
        <p class="help mb-0">Pela ordem em que as escolher — a primeira dá o tom ao conjunto.</p>
      </fieldset>

      <fieldset class="mb-3">
        <legend class="form-label">Coleções</legend>
        <div class="choice-chips" id="sf-collections">
          ${collections.map((c) => choiceChip("collection_ids", c.id, c.name, mine.has(c.id))).join("")
            || `<p class="help mb-0">Ainda não há coleções.</p>`}
        </div>
        <p class="help mb-0">Onde este conjunto aparece. Pode estar em várias, ou em nenhuma.</p>
      </fieldset>

      <div class="card p-3">
        <p class="eyebrow mb-2">Como vai aparecer na loja</p>
        <div id="sf-preview"></div>
      </div>
    </form>`;
}

function wireSetForm(dialog, set, colors) {
    const form = dialog.querySelector("#set-form");
    const chosen = (set?.colors ?? []).map((c) => c.id);
    const findColor = (id) => colors.find((c) => c.id === Number(id)) ?? null;

    const draw = () => {
        form.querySelector("#sf-preview").innerHTML = ColorSet.badge({
            name: form.querySelector("#sf-name").value.trim() || "Sem nome",
            colors: chosen.map(findColor).filter(Boolean),
        });
    };

    // The boxes say which colours; the order they were ticked in is kept here.
    form.querySelector("#sf-colors").addEventListener("change", ({ target }) => {
        const id = Number(target.value);
        if (target.checked) chosen.push(id);
        else chosen.splice(chosen.indexOf(id), 1);
        draw();
    });

    form.querySelector("#sf-name").addEventListener("input", draw);
    draw();

    return () => {
        const data = new FormData(form);
        const name = data.get("name").trim();
        if (!name) throw missing("name", "Falta o nome do conjunto.");
        if (!chosen.length) throw new Error("Escolha pelo menos uma cor.");

        return {
            id: form.dataset.setId,
            payload: {
                name,
                color_ids: chosen,
                collection_ids: data.getAll("collection_ids").map(Number),
            },
        };
    };
}

export function openSetForm({ set = null, colors, collections, after }) {
    let read;

    formDialog({
        id: "formModal",
        title: set ? "Editar conjunto" : undefined,
        body: setForm(set, colors, collections),
        submitLabel: set ? "Guardar alterações" : "Criar conjunto",
        afterRender: (dialog) => { read = wireSetForm(dialog, set, colors); },
        onSubmit: () => {
            const { id, payload } = read();
            return save(API.colorSets, id, payload, "um conjunto");
        },
        success: set ? undefined : "Conjunto criado.",
        after,
    });
}

export function openDeleteSet({ set, pieces, after }) {
    if (pieces) {
        blockedDialog({
            id: "confirmModal",
            title: `${plural(pieces, "peça é oferecida", "peças são oferecidas")} neste conjunto`,
            body: `<div class="dash-confirm-item">${ColorSet.badge(set)}</div>
                   <p class="text-body-secondary mb-0">As fotografias dessas peças estão neste conjunto,
                     por isso não pode ser apagado. Retire-o dessas peças primeiro.</p>`,
        });
        return;
    }

    confirmDialog({
        id: "confirmModal",
        title: "Apagar este conjunto?",
        body: `<div class="dash-confirm-item">${ColorSet.badge(set)}</div>
               <p class="text-body-secondary mb-0">Nenhuma peça é oferecida neste conjunto, por isso nada mais muda.</p>`,
        confirmLabel: "Apagar conjunto",
        onConfirm: () => request(API.colorSets.delete(set.id), { method: "DELETE" }),
        success: "Conjunto apagado.",
        after,
    });
}
