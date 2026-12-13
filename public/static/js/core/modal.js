import { Notify } from "./notify.js";
import { icon } from "./html.js";

export const modal = (id) => document.getElementById(id);
export const bodyOf = (id) => modal(id).querySelector(".modal-body");
export const footOf = (id) => modal(id).querySelector(".modal-footer");

const instance = (id) => bootstrap.Modal.getOrCreateInstance(modal(id));

const opened = new WeakMap();
const titles = new WeakMap();

/** The header's slots: a disc or picture before the title, an eyebrow over it. Each opening starts them empty. */
export function head(id, { title, eyebrow = "", lead = "", confirm = false } = {}) {
    const element = modal(id);
    const titleSlot = element.querySelector("[data-modal-title]");
    if (!titles.has(element)) titles.set(element, titleSlot.textContent);

    titleSlot.textContent = title ?? titles.get(element);
    const eyebrowSlot = element.querySelector("[data-modal-eyebrow]");
    eyebrowSlot.innerHTML = eyebrow;
    eyebrowSlot.hidden = !eyebrow;
    const leadSlot = element.querySelector("[data-modal-lead]");
    leadSlot.innerHTML = lead;
    leadSlot.hidden = !lead;
    element.classList.toggle("is-confirm", confirm);
}

export const open = (id, { focus = ".modal-body :is(input, textarea, select)" } = {}) => {
    const element = modal(id);
    if (!element) return;

    // Re-rendering a dialog that is already up (the product editor does, after
    // every colour or photograph) fires no second shown.bs.modal, and a close()
    // waiting for one would wait forever.
    if (element.classList.contains("show")) {
        opened.set(element, Promise.resolve());
        return;
    }

    opened.set(element, new Promise((resolve) => {
        element.addEventListener("shown.bs.modal", resolve, { once: true });
    }));

    element.addEventListener("shown.bs.modal", () => {
        element.querySelector(focus)?.focus();
    }, { once: true });

    const other = [...document.querySelectorAll(".modal.show")]
        .find((open_) => open_ !== element);
    if (other) {
        other.addEventListener("hidden.bs.modal", () => instance(id).show(), { once: true });
        return;
    }

    instance(id).show();
};

export const close = async (id) => {
    const element = modal(id);
    if (!element) return;

    await opened.get(element);
    instance(id).hide();
};

export const SAVED = "Pronto, ficou guardado. A loja já mostra a versão nova.";

export function formDialog({ id, body, submitLabel, onSubmit, success = SAVED, after, afterRender, title }) {
    head(id, { title });
    bodyOf(id).innerHTML = body;
    footOf(id).innerHTML = `
        <button class="btn btn-link me-auto" data-bs-dismiss="modal">Cancelar</button>
        <button class="btn btn-primary" data-dialog-submit>${submitLabel}</button>`;
    open(id);
    afterRender?.(modal(id));

    const submit = modal(id).querySelector("[data-dialog-submit]");
    submit.onclick = () =>
        submitting(submit, async () => {
            const result = await onSubmit(modal(id));
            await done(submit);
            await close(id);
            Notify.success(success);
            await after?.(result);
        });
    // Enter in a one-field form would otherwise submit it natively and reload the page.
    bodyOf(id).querySelector("form")?.addEventListener("submit", (event) => {
        event.preventDefault();
        submit.click();
    });
}

/** A record and what it holds, as the card a delete dialog shows. Callers escape. */
export const confirmItem = (picture, name, sub = "") => `
    <div class="dash-confirm-item">
      ${picture}
      <span class="min-w-0">
        <span class="d-block fw-bold">${name}</span>
        ${sub ? `<span class="d-block fs-8 text-body-secondary">${sub}</span>` : ""}
      </span>
    </div>`;

/** Says what goes, and the button says what it does. Focus starts on Cancelar. */
export function confirmDialog({ id, title, body, confirmLabel, onConfirm, success, after }) {
    head(id, {
        title,
        lead: `<span class="disc disc-lg bg-danger-subtle text-danger">${icon("trash-2", "icon-lg")}</span>`,
        confirm: true,
    });
    bodyOf(id).innerHTML = body;
    footOf(id).innerHTML = `
        <button class="btn btn-secondary" data-bs-dismiss="modal" data-dialog-cancel>Cancelar</button>
        <button class="btn btn-danger" data-dialog-confirm>${confirmLabel}</button>`;
    open(id, { focus: "[data-dialog-cancel]" });

    const confirmButton = modal(id).querySelector("[data-dialog-confirm]");
    confirmButton.onclick = () =>
        submitting(confirmButton, async () => {
            await onConfirm();
            await done(confirmButton);
            await close(id);
            if (success) Notify.success(success);
            await after?.();
        });
}

/** When it cannot go: why, and a way to where that is fixed. */
export function blockedDialog({ id, title, body, actionLabel, actionHref }) {
    head(id, {
        title,
        lead: `<span class="disc disc-lg disc-attention">${icon("info", "icon-lg")}</span>`,
        confirm: true,
    });
    bodyOf(id).innerHTML = body;
    footOf(id).innerHTML = `
        <button class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
        ${actionHref ? `<a class="btn btn-primary" href="${actionHref}">${actionLabel}${icon("arrow-right")}</a>` : ""}`;
    open(id, { focus: ".modal-footer [data-bs-dismiss]" });
}

/** A refusal about one field, said under that field rather than in a toast. */
export const missing = (field, message) => Object.assign(new Error(message), { field });

/** Clears the scope's field messages, then says `error`'s under its field. False when it names none there. */
export function fieldError(scope, error) {
    // A field's own hint stays in its description; only the message's id comes and goes.
    const describe = (field, id, on) => {
        const ids = (field.getAttribute("aria-describedby") ?? "").split(/\s+/).filter((each) => each && each !== id);
        if (on) ids.push(id);
        if (ids.length) field.setAttribute("aria-describedby", ids.join(" "));
        else field.removeAttribute("aria-describedby");
    };

    scope.querySelectorAll("[aria-invalid]").forEach((field) => field.removeAttribute("aria-invalid"));
    scope.querySelectorAll(".field-error[data-made]").forEach((message) => {
        scope.querySelectorAll(`[aria-describedby~="${message.id}"]`).forEach((field) => describe(field, message.id, false));
        message.remove();
    });
    const field = error?.field && scope.querySelector(`[name="${error.field}"]`);
    if (!field) return false;

    const message = document.createElement("p");
    message.className = "field-error";
    message.dataset.made = "";
    message.id = `${field.id || error.field}-error`;
    message.textContent = error.message;
    // After the field's wrapper when it has one (a field with a button inside it).
    (field.parentElement.matches(".position-relative, .field-icon") ? field.parentElement : field).after(message);
    field.setAttribute("aria-invalid", "true");
    describe(field, message.id, true);
    field.focus();
    return true;
}

// What a button says while it works and once it has, by its first word.
const WORDS = {
    Guardar: ["A guardar…", "Guardado"],
    Criar: ["A criar…", "Criado"],
    Apagar: ["A apagar…", "Apagado"],
    Juntar: ["A juntar…", "Juntado"],
    Adicionar: ["A adicionar…", "Adicionado"],
    Tirar: ["A tirar…", "Tirado"],
    Remover: ["A remover…", "Removido"],
    Entrar: ["A entrar…", null],
};
const wordsFor = (button) => WORDS[(button.dataset.label ?? button.textContent).trim().split(/\s/)[0]] ?? WORDS.Guardar;
const DONE_FOR = 1500;
const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/** The button's "Guardado ✓", held a moment so it is seen before the dialog closes. */
export async function done(button) {
    const [, word] = wordsFor(button);
    if (!word || !button.isConnected) return;
    button.removeAttribute("aria-busy");
    button.classList.add("is-done");
    button.innerHTML = `${icon("check")}<span>${word}</span>`;
    await pause(700);
}

export async function submitting(button, work) {
    // The busy style stops only the mouse; Enter and Space still reach the button.
    if (button.getAttribute("aria-busy") === "true" || button.classList.contains("is-done")) return;
    const original = button.innerHTML;
    button.dataset.label = button.textContent.trim();
    const [busyWord] = wordsFor(button);
    // Same width throughout, so nothing beside it moves.
    button.style.minWidth = `${button.offsetWidth}px`;
    button.setAttribute("aria-busy", "true");
    button.innerHTML = `<span>${busyWord}</span>`;
    const scope = button.closest(".modal, form") ?? document;
    fieldError(scope, null);

    const restore = () => {
        button.removeAttribute("aria-busy");
        button.classList.remove("is-done");
        button.innerHTML = original;
        button.style.minWidth = "";
        delete button.dataset.label;
    };

    try {
        await work();
    } catch (error) {
        restore();
        if (fieldError(scope, error)) return;
        // The server names the fields it refused; marking them says what to change.
        for (const name of Object.keys(error.errors ?? {})) {
            scope.querySelector(`[name="${name}"]`)?.setAttribute("aria-invalid", "true");
        }
        Notify.error(error.message);
        return;
    }

    if (!button.classList.contains("is-done")) await done(button);
    await pause(DONE_FOR - 700);
    restore();
}
