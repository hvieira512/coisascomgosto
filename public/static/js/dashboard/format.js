import { escapeHtml } from "../core/html.js";

export const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;

/** The edit and delete buttons that end a row; the page dispatches on data-<kind>-action. */
export const rowActions = (kind, id, name) => `
          <span class="dash-row-actions d-flex gap-1">
            <button class="btn btn-sm btn-ghost" data-${kind}-action="edit"
                    data-${kind}-id="${id}" title="Editar" aria-label="Editar ${escapeHtml(name)}">
              <span class="icon"><i class="fa-solid fa-pencil"></i></span>
            </button>
            <button class="btn btn-sm btn-ghost text-danger" data-${kind}-action="delete"
                    data-${kind}-id="${id}" title="Apagar" aria-label="Apagar ${escapeHtml(name)}">
              <span class="icon"><i class="fa-solid fa-trash"></i></span>
            </button>
          </span>`;
