// The catalogue's state lives in the query string, so a link opens the same
// pieces and Back undoes a filter. Every group holds a list of values; `q`
// holds at most one.
export const StoreFilters = (function () {
    const GROUPS = {
        q: "Pesquisa",
        collection_id: "Colecção",
        type_id: "Tipo",
        material_id: "Material",
    };

    let state = {};
    let page = 1;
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
        page = Math.max(1, parseInt(params.get("page"), 10) || 1);
    }

    function changed({ push = true } = {}) {
        const params = new URLSearchParams();
        Object.entries(state).forEach(([group, values]) => values.forEach((v) => params.append(group, v)));
        if (page > 1) params.set("page", page);

        const query = params.toString();
        const url = query ? `${window.location.pathname}?${query}` : window.location.pathname;
        window.history[push ? "pushState" : "replaceState"](null, "", url);
        listeners.forEach((fn) => fn());
    }

    const active = () => structuredClone(state);

    const selections = () => Object.entries(state).flatMap(([group, values]) => values.map((value) => ({ group, value })));

    const isSelected = (group, value) => Boolean(state[group]?.includes(String(value)));

    function toggle(group, value) {
        const wanted = String(value);
        const current = state[group] ?? [];
        const next = current.includes(wanted) ? current.filter((v) => v !== wanted) : [...current, wanted];

        if (next.length) state[group] = next;
        else delete state[group];
        page = 1;
        changed();
    }

    // Typing replaces the entry rather than stacking one per keystroke.
    function search(term) {
        if (term) state.q = [term];
        else delete state.q;
        page = 1;
        changed({ push: false });
    }

    function clearGroup(group) {
        if (!state[group]) return;
        delete state[group];
        page = 1;
        changed();
    }

    function clearAll() {
        state = {};
        page = 1;
        changed();
    }

    function goTo(wanted, { push = true } = {}) {
        page = wanted;
        changed({ push });
    }

    function reload() {
        readFromUrl();
        listeners.forEach((fn) => fn());
    }

    const labelFor = (group, value) => (group === "q" ? `“${value}”` : labels[`${group}:${value}`] ?? `#${value}`);

    readFromUrl();

    return {
        GROUPS,
        active,
        selections,
        isSelected,
        toggle,
        search,
        clearGroup,
        clearAll,
        goTo,
        reload,
        labelFor,
        term: () => state.q?.[0] ?? "",
        page: () => page,
        registerLabel: (group, value, label) => { labels[`${group}:${value}`] = label; },
        onChange: (fn) => listeners.push(fn),
    };
})();
