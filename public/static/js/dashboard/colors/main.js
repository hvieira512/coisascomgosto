import { API, list } from "../../core/api.js";
import { escapeHtml } from "../../core/html.js";
import {
    emptyRow, failed, filterValues, keepTrying, onAddByName, onFilter, onRowClick, plural,
} from "../format.js";
import { colorList, openColorForm, openDeleteColor } from "./palette.js";
import { openDeleteSet, openSetForm, setRow } from "./sets.js";

let sets = [];
let colors = [];
let collections = [];

const findSet = (id) => sets.find((s) => s.id === Number(id)) ?? null;
const findColor = (id) => colors.find((c) => c.id === Number(id)) ?? null;
const control = (id) => document.getElementById(id);
const filterForm = control("set-filters");

// Every set is already in memory, so the filters narrow the list here.
function matches(set, { q, collection_id, pieces }) {
    if (q && !set.name.toLowerCase().includes(q.toLowerCase())) return false;
    if (collection_id && !(set.collections ?? []).some((c) => c.id === Number(collection_id))) return false;
    if (pieces === "none" && set.pieces > 0) return false;
    if (pieces === "some" && set.pieces === 0) return false;
    return true;
}

function renderSets() {
    const filters = filterValues(filterForm);
    const filtered = Object.values(filters).some(Boolean);
    const shown = filtered ? sets.filter((set) => matches(set, filters)) : sets;

    control("set-rows").innerHTML = shown.length
        ? shown.map((set) => setRow(set, set.pieces)).join("")
        : filtered
            ? emptyRow({
                icon: "filter-x",
                title: "Nenhum conjunto corresponde aos filtros",
                text: "Tire um filtro ou procure por outra palavra.",
                action: `<button class="btn btn-secondary" type="button" data-clear-filters>Limpar filtros</button>`,
            })
            : emptyRow({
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

onFilter(filterForm, renderSets, 150);

async function loadColors() {
    colors = await list(API.colors.list, "colors",
                        { fallback: "Não conseguimos abrir as cores." });

    document.getElementById("color-rows").innerHTML = colorList(colors, sets);
    document.getElementById("color-count").textContent = String(colors.length);
    renderSets();
}

const reloadBoth = async () => { await loadSets(); await loadColors(); };

onAddByName(control("color-form"),
            { endpoints: API.colors, what: "uma cor", success: "Cor adicionada.", after: loadColors });

onRowClick(control("color-rows"), "color", {
    edit: (id) => openColorForm({ color: findColor(id), after: reloadBoth }),
    delete: (id) => openDeleteColor({
        color: findColor(id),
        using: sets.filter((set) => set.colors.some((c) => c.id === Number(id))),
        after: reloadBoth,
    }),
});

onRowClick(control("set-rows"), "set", {
    edit: async (id) => {
        await ready;
        openSetForm({ set: findSet(id), colors, collections, after: reloadBoth });
    },
    delete: (id) => {
        const set = findSet(id);
        if (set) openDeleteSet({ set, pieces: set.pieces, after: reloadBoth });
    },
});

document.getElementById("new-set").addEventListener("click", async () => {
    await ready;
    openSetForm({ colors, collections, after: reloadBoth });
});

// The sets come before the colours, so the rows can be clicked while the set
// form would still open with no colours to tick; the form waits for both lists.
const ready = Promise.all([
    // The sets first: the colour panel flags a colour no set uses.
    keepTrying(control("set-rows"), reloadBoth),
    list(API.collections.list, "collections", { orEmpty: true }).then((all) => {
        collections = all;
        control("set-filter-collection").insertAdjacentHTML("beforeend",
            collections.map((c) => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join(""));
    }).catch(failed),
]);
