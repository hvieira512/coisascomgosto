// The catalogue's state lives in the query string, so a link opens the same
// pieces and Back undoes a filter. Every group holds a list of values; `q`
// holds at most one.
export const GROUPS = {
    q: "Pesquisa",
    collection_id: "Coleção",
    type_id: "Tipo",
    material_id: "Material",
};

let state = {};
let currentPage = 1;
const labels = {};
const listeners = [];

function readFromUrl() {
    const params = new URLSearchParams(window.location.search);
    state = {};
    Object.keys(GROUPS).forEach((group) => {
        // The API ignores an id that is not a number, so a chip for one would filter nothing.
        const valid = group === "q" ? Boolean : (v) => /^\d+$/.test(v);
        const values = [...new Set(params.getAll(group).filter(valid))];
        if (values.length) state[group] = group === "q" ? values.slice(0, 1) : values;
    });
    currentPage = Math.max(1, parseInt(params.get("page"), 10) || 1);
}

function changed({ push = true } = {}) {
    const params = new URLSearchParams();
    Object.entries(state).forEach(([group, values]) => values.forEach((v) => params.append(group, v)));
    if (currentPage > 1) params.set("page", currentPage);

    const query = params.toString();
    const url = query ? `${window.location.pathname}?${query}` : window.location.pathname;
    window.history[push ? "pushState" : "replaceState"](null, "", url);
    listeners.forEach((fn) => fn());
}

export const active = () => structuredClone(state);

export const selections = () => Object.entries(state).flatMap(([group, values]) => values.map((value) => ({ group, value })));

export const isSelected = (group, value) => Boolean(state[group]?.includes(String(value)));

export function toggle(group, value) {
    const wanted = String(value);
    const current = state[group] ?? [];
    const next = current.includes(wanted) ? current.filter((v) => v !== wanted) : [...current, wanted];

    if (next.length) state[group] = next;
    else delete state[group];
    currentPage = 1;
    changed();
}

// Typing replaces the entry rather than stacking one per keystroke.
export function search(term) {
    if (term) state.q = [term];
    else delete state.q;
    currentPage = 1;
    changed({ push: false });
}

export function clearGroup(group) {
    if (!state[group]) return;
    delete state[group];
    currentPage = 1;
    changed();
}

export function clearAll() {
    state = {};
    currentPage = 1;
    changed();
}

export function goTo(wanted, { push = true } = {}) {
    currentPage = wanted;
    changed({ push });
}

export function reload() {
    readFromUrl();
    listeners.forEach((fn) => fn());
}

export const labelFor = (group, value) => (group === "q" ? `“${value}”` : labels[`${group}:${value}`] ?? `#${value}`);

export const term = () => state.q?.[0] ?? "";

export const page = () => currentPage;

export const registerLabel = (group, value, label) => { labels[`${group}:${value}`] = label; };

export const onChange = (fn) => listeners.push(fn);

readFromUrl();
