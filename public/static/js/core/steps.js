import { bodyOf, close, done, fieldError, footOf, head, modal, open, submitting } from "./modal.js";
import { Notify } from "./notify.js";
import { escapeHtml, icon } from "./html.js";

/** Several [data-step] groups in one dialog; nothing is sent before the last. `headings` retitles the dialog per step. */
export function stepDialog({
    id, body, titles, headings = [], validate = [], finishLabel, onFinish, onShow,
    success, after, afterRender,
}) {
    head(id);
    bodyOf(id).innerHTML = body;

    footOf(id).innerHTML = `
        <button class="btn btn-link me-auto" data-bs-dismiss="modal">Cancelar</button>
        <button class="btn btn-secondary" data-step-back>Voltar</button>
        <button class="btn btn-primary" data-step-next></button>`;

    const root = modal(id);
    const panels = [...root.querySelectorAll("[data-step]")];
    const eyebrow = root.querySelector("[data-modal-eyebrow]");
    const title = root.querySelector("[data-modal-title]");
    const original = title.textContent;
    const back = root.querySelector("[data-step-back]");
    const next = root.querySelector("[data-step-next]");

    let current = 0;
    const last = () => current === panels.length - 1;

    function show(index, { focus = true, from = "right" } = {}) {
        current = index;
        panels[index].style.setProperty("--step-from", from === "left" ? "-1.5rem" : "1.5rem");
        panels.forEach((panel, i) => { panel.hidden = i !== index; });

        const dashes = panels.map((_, i) => `<span${i <= index ? ' class="is-done"' : ""}></span>`).join("");
        eyebrow.hidden = false;
        eyebrow.innerHTML = `
            <span class="step-dashes" data-step-progress role="progressbar" aria-label="Progresso"
                  aria-valuemin="1" aria-valuemax="${panels.length}" aria-valuenow="${index + 1}">${dashes}</span>
            <span data-step-label>Passo ${index + 1} de ${panels.length} · ${escapeHtml(titles[index])}</span>`;
        title.textContent = headings[index] ?? original;
        back.hidden = index === 0;
        next.innerHTML = last() ? escapeHtml(finishLabel) : `Continuar${icon("arrow-right")}`;
        onShow?.(index, root);

        if (focus) {
            panels[index].querySelector(":is(input, textarea, select, button)")?.focus();
        }
    }

    back.onclick = () => show(current - 1, { from: "left" });

    next.onclick = () => {
        if (!last()) {
            try {
                validate[current]?.(root);
            } catch (error) {
                if (!fieldError(root, error)) Notify.error(error.message);
                return;
            }
            fieldError(root, null);
            show(current + 1);
            return;
        }

        return submitting(next, async () => {
            validate[current]?.(root);
            const result = await onFinish(root);
            await done(next);
            await close(id);
            if (success) Notify.success(success);
            await after?.(result);
        });
    };

    open(id);
    afterRender?.(root);
    show(0, { focus: false });
}
