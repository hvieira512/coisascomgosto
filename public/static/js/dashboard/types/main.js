import { API, list, request } from "../../core/api.js";
import { escapeHtml, icon } from "../../core/html.js";
import { emptyState, loadFailed, nameTaken, onRowClick, piecesCell, plural, rowMenu, thumb } from "../format.js";
import { blockedDialog, confirmDialog, formDialog, missing } from "../../core/modal.js";
import { Notify } from "../../core/notify.js";
import { mountMaterials } from "./materials.js";

// The drawings a piece without a photograph can borrow, named as the owners would.
const ICONS = [
    ["box", "Caixa"], ["archive", "Arca"], ["circle-dot", "Círculo"], ["heart", "Coração"],
    ["image", "Moldura"], ["flower-2", "Bastidor"], ["gift", "Presente"], ["star", "Estrela"],
    ["bottle-wine", "Garrafa"], ["brush", "Pincel"], ["scroll", "Pergaminho"], ["key", "Chave"],
    ["magnet", "Íman"], ["tag", "Etiqueta"],
];

let types = [];

// The photograph is one of the type's own pieces, borrowed the way the shop's
// family tiles borrow it. Without one the type shows the drawing it lends.
function typeRow(type) {
    const pieces = type.pieces ?? 0;
    const drawing = icon(type.drawing);

    return `
      <li class="dash-row" data-type-id="${type.id}">
        ${type.image
            ? `<img class="dash-row-thumb" src="${escapeHtml(type.image.url)}" alt="">`
            : `<span class="dash-row-thumb d-inline-flex align-items-center justify-content-center fs-4">${drawing}</span>`}
        <div class="min-w-0">
          <span class="dash-row-name">${escapeHtml(type.name)}</span>
          ${type.description ? `<span class="dash-row-sub">${escapeHtml(type.description)}</span>` : ""}
        </div>
        <div class="dash-row-wide"><span class="dash-type-icon" title="Sem fotografia, as peças mostram este desenho">${drawing}</span></div>
        <div class="dash-row-cell text-body">${piecesCell(pieces)}</div>
        ${rowMenu("type", type.id, type.name, {
            deleteLabel: "Apagar tipo…",
            deleteNote: pieces ? `tem ${plural(pieces, "peça", "peças")}` : "",
        })}
      </li>`;
}

// The count comes with the type, from the same query the shop's landing page asks.
async function loadTypes() {
    types = await list(API.productTypes.list, "product_types",
                       { fallback: "Não conseguimos abrir os tipos." });

    document.getElementById("type-rows").innerHTML = types.length
        ? types.map(typeRow).join("")
        : emptyState({
            icon: "shapes",
            title: "Ainda sem tipos",
            text: "Cada peça precisa de um. Crie o primeiro com «Novo tipo».",
        });

    const pieces = types.reduce((total, type) => total + (type.pieces ?? 0), 0);
    document.getElementById("type-count").textContent =
        `${plural(types.length, "tipo", "tipos")} · ${plural(pieces, "peça", "peças")}`;
}

const findType = (id) => types.find((type) => type.id === Number(id)) ?? null;

const iconChoice = (value, label, chosen) => `
    <input class="btn-check" type="radio" name="icon" id="tf-icon-${value || "guess"}" value="${value}"
           ${chosen ? "checked" : ""}>
    <label class="btn btn-icon" for="tf-icon-${value || "guess"}" title="${label}">
      ${value ? icon(value) : icon("search")}<span class="visually-hidden">${label}</span>
    </label>`;

function typeForm(type = null) {
    const current = type?.icon ?? "";

    return `
    <form id="type-form" data-type-id="${type?.id ?? ""}">
      <div class="mb-3">
        <label class="form-label" for="tf-name">Nome</label>
        <input class="form-control" id="tf-name" name="name" required maxlength="180"
               value="${escapeHtml(type?.name ?? "")}" placeholder="Caixa">
        <p class="help mb-0">A família da peça. A forma vai no nome da peça — "Caixa rectangular".</p>
      </div>

      <div class="mb-3">
        <label class="form-label" for="tf-description">Descrição</label>
        <textarea class="form-control" id="tf-description" name="description" rows="2"
                  placeholder="O que é esta família de peças.">${escapeHtml(type?.description ?? "")}</textarea>
      </div>

      <fieldset>
        <legend class="form-label">O desenho das peças sem fotografia</legend>
        <div class="dash-icon-choices" role="radiogroup">
          ${iconChoice("", "Adivinhar pelo nome", !current)}
          ${ICONS.map(([value, label]) => iconChoice(value, label, current === value)).join("")}
        </div>
        <p class="help mb-0" id="tf-icon-label"></p>
      </fieldset>
    </form>`;
}

function wireIconLabel(dialog) {
    const label = dialog.querySelector("#tf-icon-label");
    const draw = () => {
        const chosen = dialog.querySelector('[name="icon"]:checked');
        label.textContent = dialog.querySelector(`label[for="${chosen.id}"]`).title;
    };
    dialog.querySelector(".dash-icon-choices").addEventListener("change", draw);
    draw();
}

function payloadFrom(dialog) {
    const form = dialog.querySelector("#type-form");
    const payload = Object.fromEntries(
        [...new FormData(form)].map(([field, raw]) => [field, raw.trim()]).filter(([, value]) => value)
    );
    if (!payload.name) throw missing("name", "Falta o nome do tipo.");

    return { id: form.dataset.typeId, payload };
}

function openTypeForm({ modalId, type = null }) {
    formDialog({
        id: modalId,
        body: typeForm(type),
        submitLabel: type ? "Guardar alterações" : "Criar tipo",
        afterRender: wireIconLabel,
        onSubmit: async (dialog) => {
            const { id, payload } = payloadFrom(dialog);
            try {
                return await request(id ? API.productTypes.update(id) : API.productTypes.create,
                                     { method: id ? "PUT" : "POST", body: payload,
                                       fallback: "Não ficou guardado. O que escreveu continua aqui: tente outra vez daqui a pouco." });
            } catch (error) {
                throw nameTaken(error, "um tipo");
            }
        },
        success: type ? "Pronto, ficou guardado. A loja já mostra a versão nova." : "Tipo criado.",
        after: loadTypes,
    });
}

async function openDeleteType(id) {
    const type = findType(id);
    if (!type) return;

    const pieces = type.pieces ?? 0;

    if (pieces) {
        const { products } = await request(API.products.list, {
            params: { type_id: type.id, limit: 4 }, partial: true,
        });
        const thumbs = products.map((product) => thumb(product, "")).join("");

        blockedDialog({
            id: "deleteTypeModal",
            title: `${type.name} ainda tem ${plural(pieces, "peça", "peças")}`,
            body: `<p class="text-body-secondary mb-0">Cada peça tem de ter um tipo, por isso este
                     não pode ser apagado. Mude essas peças para outro tipo primeiro.</p>
                   <div class="dash-confirm-thumbs" aria-hidden="true">${thumbs}</div>`,
            actionLabel: `Ver ${pieces === 1 ? "a peça" : `as ${pieces} peças`}`,
            actionHref: `/dashboard/products?tipo=${type.id}`,
        });
        return;
    }

    confirmDialog({
        id: "deleteTypeModal",
        title: "Apagar este tipo?",
        body: `<p class="mb-0">Apagar <strong>${escapeHtml(type.name)}</strong>. Não tem peças, por
                 isso nada mais muda.</p>`,
        confirmLabel: "Apagar tipo",
        onConfirm: () => request(API.productTypes.delete(id),
                                 { method: "DELETE", fallback: "Não conseguimos apagar. Tente outra vez daqui a pouco." }),
        success: "Tipo apagado.",
        after: loadTypes,
    });
}

onRowClick(document.getElementById("type-rows"), "type", {
    edit: (id) => openTypeForm({ modalId: "editTypeModal", type: findType(id) }),
    delete: (id) => openDeleteType(id).catch((error) => Notify.error(error.message)),
});

document.getElementById("new-type").addEventListener("click", () =>
    openTypeForm({ modalId: "newTypeModal" })
);

const startTypes = () => loadTypes().catch((error) => loadFailed(document.getElementById("type-rows"), error, startTypes));
startTypes();
const materials = mountMaterials();
const startMaterials = () => materials.load().catch((error) => loadFailed(document.getElementById("material-rows"), error, startMaterials));
startMaterials();
