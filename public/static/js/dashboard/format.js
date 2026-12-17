import { request } from "../core/api.js";
import { ColorSet } from "../core/color-set.js";
import { escapeHtml, icon } from "../core/html.js";
import { submitting } from "../core/modal.js";
import { Notify } from "../core/notify.js";
import { ProductPlaceholder } from "../core/placeholder.js";

export const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;

/** A piece's first photograph, or the drawing its type lends. */
export const thumb = (product, className = "dash-row-thumb") => product.primary_image
    ? `<img class="${className}" src="${escapeHtml(product.primary_image.url)}" alt="">`
    : ProductPlaceholder.markup(product, className);

/** Creates the record, or updates it when there is an id. `what` names it when the name is taken. */
export async function save(endpoints, id, body, what) {
    try {
        return await request(id ? endpoints.update(id) : endpoints.create, { method: id ? "PUT" : "POST", body });
    } catch (error) {
        if (error.status === 409) error.message = `Já existe ${what} com esse nome.`;
        throw error;
    }
}

/** A side panel's one-line form that creates a record from what is typed in it. */
export function onAddByName(form, { endpoints, what, success, after }) {
    form.addEventListener("submit", (event) => {
        event.preventDefault();
        const body = Object.fromEntries(new FormData(form));
        body.name = body.name.trim();
        if (!body.name) return;

        submitting(event.submitter ?? form.querySelector("button"), async () => {
            await save(endpoints, null, body, what);
            form.elements.namedItem("name").value = "";
            Notify.success(success);
            await after();
        });
    });
}

/** A filter bar's values, the search trimmed. */
export function filterValues(form) {
    const values = Object.fromEntries(new FormData(form));
    values.q = values.q.trim();
    return values;
}

/** Runs `changed` on every edit of a filter bar (typing waits `wait` ms); any [data-clear-filters] empties it. */
export function onFilter(form, changed, wait) {
    let timer;
    form.addEventListener("input", (event) => {
        clearTimeout(timer);
        timer = setTimeout(changed, event.target.type === "search" ? wait : 0);
    });
    form.addEventListener("submit", (event) => event.preventDefault());
    document.addEventListener("click", (event) => {
        if (!event.target.closest("[data-clear-filters]")) return;
        form.reset();
        changed();
    });
}

/** A checkbox drawn as a chip; `before` is markup ahead of the label, a swatch say. */
export const choiceChip = (name, value, label, checked, before = "") => `
    <label class="choice-chip">
      <input class="form-check-input" type="checkbox" name="${name}" value="${value}"${checked ? " checked" : ""}>
      ${before}${escapeHtml(label)}
    </label>`;

/** A colour set as a checkbox: the pill, ringed and ticked when chosen. */
export const colorSetChoice = (set, checked, title = set.name) => `
    <label class="variant-choice" title="${escapeHtml(title)}">
      <input class="btn-check" type="checkbox" name="color_set_ids" value="${set.id}"${checked ? " checked" : ""}>
      ${ColorSet.badge(set)}${icon("check")}
    </label>`;

/** "N peças", or a quiet pill when there are none. */
export const piecesCell = (pieces) => pieces
    ? plural(pieces, "peça", "peças")
    : `<span class="badge rounded-pill badge-quiet">Sem peças</span>`;

/**
 * What ends a row: a pencil from lg, and a "⋯" menu holding Editar, Ver na loja
 * and Apagar — Apagar is only ever reached through the menu. The page dispatches
 * on data-<kind>-action. With `go`, a phone gets a chevron instead (the row opens
 * the editor, which has Apagar).
 */
export function rowMenu(kind, id, name, {
    editLabel = "Editar", view = "", deleteLabel = "Apagar…", deleteNote = "", pencil = true, go = false,
} = {}) {
    const attrs = (action) => `data-${kind}-action="${action}" data-${kind}-id="${id}"`;
    const label = escapeHtml(name);

    return `
      <div class="dash-row-actions${go ? " dash-row-wide" : ""}">
        ${pencil ? `
        <button class="btn btn-icon btn-ghost d-none d-lg-inline-flex" type="button" ${attrs("edit")}
                title="${editLabel}" aria-label="${editLabel} ${label}">${icon("pencil")}</button>` : ""}
        <div class="dropdown">
          <button class="btn btn-icon btn-ghost" type="button" data-bs-toggle="dropdown"
                  aria-expanded="false" aria-label="Mais acções: ${label}">${icon("ellipsis-vertical")}</button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><button class="dropdown-item" type="button" ${attrs("edit")}>${icon("pencil")}${editLabel}</button></li>
            ${view ? `<li><a class="dropdown-item" href="${escapeHtml(view)}" target="_blank" rel="noopener">${icon("external-link")}Ver na loja</a></li>` : ""}
            <li><hr class="dropdown-divider"></li>
            <li><button class="dropdown-item text-danger" type="button" ${attrs("delete")}>${icon("trash-2")}
              <span>${deleteLabel}${deleteNote ? `<span class="d-block fs-8 text-body-secondary">${escapeHtml(deleteNote)}</span>` : ""}</span>
            </button></li>
          </ul>
        </div>
      </div>
      ${go ? `<span class="dash-row-go" aria-hidden="true">${icon("chevron-right")}</span>` : ""}`;
}

/**
 * Routes a click inside a list: a menu or row action to `actions[action](id)`,
 * anywhere else on a row to `actions.edit(id)`. The menu's own toggle and links
 * are left alone.
 */
export function onRowClick(list, kind, actions) {
    const key = kind.replace(/-(\w)/g, (_, c) => c.toUpperCase());
    list.addEventListener("click", (event) => {
        const trigger = event.target.closest(`[data-${kind}-action]`);
        if (trigger) {
            actions[trigger.dataset[`${key}Action`]]?.(trigger.dataset[`${key}Id`]);
            return;
        }
        if (event.target.closest(".dropdown, a, button")) return;

        const row = event.target.closest(`[data-${kind}-id]`);
        if (row) actions.edit(row.dataset[`${key}Id`]);
    });
}

/** The empty or no-match state that takes a list's place. */
export const emptyState = ({ icon: name, title, text, action = "" }) => `
    <div class="card empty-state">
      <span class="disc disc-lg disc-calm">${icon(name, "icon-lg")}</span>
      <h2 class="h3">${title}</h2>
      <p>${text}</p>
      ${action}
    </div>`;

/** The same, as the one row of a table's body. */
export const emptyRow = (state) =>
    `<tr class="dash-table-empty"><td colspan="99">${emptyState(state)}</td></tr>`;

/** A list that would not load says so where it would be, with a way to ask again. */
export function loadFailed(target, error, retry) {
    const state = {
        icon: "triangle-alert",
        title: escapeHtml(error.message),
        text: "Veja se a internet está ligada e carregue em “Tentar outra vez”.",
        action: `<button class="btn btn-primary" type="button" data-retry>Tentar outra vez</button>`,
    };
    target.innerHTML = target.tagName === "TBODY" ? emptyRow(state) : emptyState(state);
    target.querySelector("[data-retry]").addEventListener("click", retry, { once: true });
}

/** Runs `load`; if it fails, `target` says so and offers to run it again. */
export const keepTrying = (target, load) =>
    load().catch((error) => loadFailed(target, error, () => keepTrying(target, load)));

export const failed = (error) => Notify.error(error.message);

/** A form's fields, trimmed, without the empty ones. */
export const filled = (data) =>
    Object.fromEntries([...data].map(([field, raw]) => [field, raw.trim()]).filter(([, value]) => value));
