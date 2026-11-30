import { API, list, request } from "../../core/api.js";
import { Notify } from "../../core/notify.js";
import { confirmDialog, confirmItem } from "../../core/modal.js";
import { escapeHtml, icon } from "../../core/html.js";
import { emptyState, onRowClick, piecesCell, plural, rowMenu } from "../format.js";
import { openCollectionForm } from "./form.js";

let collections = [];
let colorSets = [];

const findCollection = (id) =>
    collections.find((collection) => collection.id === Number(id)) ?? null;

const cover = (collection) => collection.image_url
    ? `<img class="dash-row-thumb dash-cover" src="${escapeHtml(collection.image_url)}" alt="">`
    : `<button class="dash-cover-empty" type="button" data-collection-action="edit"
               data-collection-id="${collection.id}" aria-label="Escolher a capa de ${escapeHtml(collection.name)}">
         ${icon("image-plus")}</button>`;

const noCover = `<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Sem capa</span>`;

function collectionRow(collection) {
    const sets = colorSets.filter((set) => (set.collections ?? []).some((c) => c.id === collection.id)).length;

    return `
      <li class="dash-row" data-collection-id="${collection.id}">
        ${cover(collection)}
        <div class="min-w-0">
          <span class="dash-row-name">${escapeHtml(collection.name)}</span>
          <span class="dash-row-sub">${escapeHtml(collection.description || "Sem descrição")}</span>
        </div>
        <div class="dash-row-cell text-body dash-row-wide">${plural(sets, "conjunto", "conjuntos")}</div>
        <div class="dash-row-cell text-body">${piecesCell(collection.pieces)}</div>
        <div>${collection.image_url ? "" : noCover}</div>
        ${rowMenu("collection", collection.id, collection.name, { deleteLabel: "Apagar colecção…" })}
      </li>`;
}

async function loadCollections() {
    const [all, sets] = await Promise.all([
        list(API.collections.list, "collections",
             { fallback: "Erro ao carregar as colecções." }),
        list(API.colorSets.list, "color_sets",
             { fallback: "Erro ao carregar os conjuntos de cores." }),
    ]);
    collections = all;
    colorSets = sets;

    document.getElementById("collection-rows").innerHTML = all.length
        ? all.map(collectionRow).join("")
        : emptyState({
            icon: "layers",
            title: "Ainda sem colecções",
            text: "Uma colecção reúne conjuntos de cor. Crie a primeira com «Nova colecção».",
        });

    const uncovered = all.filter((c) => !c.image_url).length;
    document.getElementById("collection-count").innerHTML =
        `<span>${plural(all.length, "colecção", "colecções")}</span>`
        + (uncovered ? `<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">${uncovered} sem capa</span>` : "");
}

const editing = (collection) =>
    openCollectionForm({
        modalId: "editCollectionModal",
        collection,
        colorSets,
        after: loadCollections,
    });

function openDelete(id) {
    const collection = findCollection(id);
    if (!collection) return;

    const { pieces } = collection;

    const detail = pieces
        ? `${plural(pieces, "peça deixa", "peças deixam")} de pertencer a uma colecção.
           ${pieces === 1 ? "A peça" : "As peças"} e as fotografias mantêm-se.`
        : "Não tem peças, por isso nada mais muda.";

    confirmDialog({
        id: "deleteCollectionModal",
        title: "Apagar esta colecção?",
        body: `${confirmItem(collection.image_url ? `<img src="${escapeHtml(collection.image_url)}" alt="">` : "",
                             escapeHtml(collection.name), escapeHtml(collection.description ?? ""))}
               <p class="text-body-secondary mb-0">${detail}</p>`,
        confirmLabel: "Apagar colecção",
        onConfirm: () => request(API.collections.delete(id),
                                 { method: "DELETE", fallback: "Não foi possível apagar." }),
        success: "Colecção apagada.",
        after: loadCollections,
    });
}

onRowClick(document.getElementById("collection-rows"), "collection", {
    edit: (id) => editing(findCollection(id)),
    delete: openDelete,
});

document.getElementById("new-collection").addEventListener("click", () =>
    openCollectionForm({
        modalId: "newCollectionModal",
        colorSets,
        after: loadCollections,
    })
);

loadCollections().catch((error) => Notify.error(error.message));
