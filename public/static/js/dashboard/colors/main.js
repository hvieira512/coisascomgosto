import { API, list, request } from "../../core/api.js";
import { Notify } from "../../core/notify.js";
import { escapeHtml } from "../../core/html.js";
import { emptyState, loadFailed, nameTaken, onRowClick, plural } from "../format.js";
import { colorList, openColorForm, openDeleteColor } from "./palette.js";
import { openDeleteSet, openSetForm, setRow } from "./sets.js";
import { submitting } from "../../core/modal.js";

let sets = [];
let colors = [];
let collections = [];

const filters = { q: "", collection_id: "", pieces: "" };

const findSet = (id) => sets.find((s) => s.id === Number(id)) ?? null;
const findColor = (id) => colors.find((c) => c.id === Number(id)) ?? null;
const control = (id) => document.getElementById(id);

// Every set is already in memory, so the filters narrow the list here.
function matches(set) {
    if (filters.q && !set.name.toLowerCase().includes(filters.q.toLowerCase())) return false;
    if (filters.collection_id
        && !(set.collections ?? []).some((c) => c.id === Number(filters.collection_id))) return false;
    if (filters.pieces === "none" && set.pieces > 0) return false;
    if (filters.pieces === "some" && set.pieces === 0) return false;
    return true;
}

function renderSets() {
    const filtered = Object.values(filters).some(Boolean);
    const shown = filtered ? sets.filter(matches) : sets;

    control("set-rows").innerHTML = shown.length
        ? shown.map((set) => setRow(set, set.pieces)).join("")
        : filtered
            ? emptyState({
                icon: "filter-x",
                title: "Nenhum conjunto corresponde aos filtros",
                text: "Tire um filtro ou procure por outra palavra.",
                action: `<button class="btn btn-secondary" type="button" data-clear-filters>Limpar filtros</button>`,
            })
            : emptyState({
                icon: "palette",
                title: "Ainda sem conjuntos",
                text: "Cada peça é oferecida num deles. Junte cores e crie o primeiro com «Novo conjunto».",
            });

    control("set-count").textContent = filtered
        ? `${shown.length} de ${plural(sets.length, "conjunto", "conjuntos")}`
        : `${plural(sets.length, "conjunto", "conjuntos")} · ${plural(colors.length, "cor", "cores")}. `
          + "Um conjunto é a combinação em que uma peça se faz.";
    control("set-filter-clear").hidden = !filtered;
}

async function loadSets() {
    sets = await list(API.colorSets.list, "color_sets",
                      { fallback: "Não conseguimos abrir os conjuntos." });
    renderSets();
}

let searchTimer;
control("set-filter-q").addEventListener("input", (event) => {
    clearTimeout(searchTimer);
    filters.q = event.target.value.trim();
    searchTimer = setTimeout(renderSets, 150);
});

[["set-filter-collection", "collection_id"], ["set-filter-pieces", "pieces"]].forEach(([id, key]) => {
    control(id).addEventListener("change", (event) => {
        filters[key] = event.target.value;
        renderSets();
    });
});

const clearFilters = () => {
    Object.keys(filters).forEach((key) => { filters[key] = ""; });
    ["set-filter-q", "set-filter-collection", "set-filter-pieces"].forEach((id) => {
        control(id).value = "";
    });
    renderSets();
};
control("set-filter-clear").addEventListener("click", clearFilters);

async function loadColors() {
    colors = await list(API.colors.list, "colors",
                        { fallback: "Não conseguimos abrir as cores." });

    document.getElementById("color-rows").innerHTML = colorList(colors, sets);
    document.getElementById("color-count").textContent = String(colors.length);
    renderSets();
}

const reloadBoth = async () => { await loadSets(); await loadColors(); };

document.getElementById("color-form").addEventListener("submit", (event) => {
    event.preventDefault();
    const nameInput = document.getElementById("color-name");
    const name = nameInput.value.trim();
    if (!name) return;

    return submitting(event.submitter ?? event.target.querySelector("button"), async () => {
        try {
            await request(API.colors.create, {
                method: "POST",
                body: { name, hex: document.getElementById("color-hex").value },
                fallback: "Não ficou guardado. O que escreveu continua aqui: tente outra vez daqui a pouco.",
            });
        } catch (error) {
            throw nameTaken(error, "uma cor");
        }
        nameInput.value = "";
        Notify.success("Cor adicionada.");
        await loadColors();
    });
});

document.getElementById("color-rows").addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-color-action]");
    if (!trigger) return;

    const color = findColor(trigger.dataset.colorId);
    if (!color) return;

    if (trigger.dataset.colorAction === "edit") {
        openColorForm({ color, after: reloadBoth });
    }
    if (trigger.dataset.colorAction === "delete") {
        openDeleteColor({
            color,
            using: sets.filter((set) => set.colors.some((c) => c.id === color.id)),
            after: reloadBoth,
        });
    }
});

onRowClick(control("set-rows"), "set", {
    edit: (id) => openSetForm({ modalId: "editSetModal", set: findSet(id), colors, collections, after: reloadBoth }),
    delete: (id) => {
        const set = findSet(id);
        if (set) openDeleteSet({ set, pieces: set.pieces, after: reloadBoth });
    },
});

control("set-rows").addEventListener("click", (event) => {
    if (event.target.closest("[data-clear-filters]")) clearFilters();
});

document.getElementById("new-set").addEventListener("click", () =>
    openSetForm({ modalId: "newSetModal", colors, collections, after: reloadBoth })
);

// The sets first: the colour panel flags a colour no set uses.
const startLists = () => reloadBoth().catch((error) => loadFailed(control("set-rows"), error, startLists));
startLists();

list(API.collections.list, "collections", { orEmpty: true }).then((all) => {
    collections = all;
    control("set-filter-collection").insertAdjacentHTML("beforeend",
        collections.map((c) => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join(""));
}).catch((error) => Notify.error(error.message));
