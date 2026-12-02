import { Notify } from "./notify.js";
import { escapeHtml, icon } from "./html.js";

export const PhotoPicker = (function () {
    const ACCEPT = "image/jpeg,image/png,image/webp";
    const MAX_BYTES = 5 * 1024 * 1024;

    const DEFAULT_HINT = "Arraste para aqui, escolha um ficheiro ou tire uma fotografia";

    function acceptable(file) {
        if (!file.type.startsWith("image/")) {
            Notify.error(`“${file.name}” não é uma fotografia. Escolha uma imagem (JPG, PNG ou WebP).`);
            return false;
        }
        if (file.size > MAX_BYTES) {
            Notify.error(`Esta fotografia é grande demais (mais de ${MAX_BYTES / 1024 / 1024} MB). Escolha outra, ou tire-a de novo com menos qualidade.`);
            return false;
        }
        return true;
    }

    function mount(container, {
        multiple = false, hint = DEFAULT_HINT, initial = [], onRemoveStored = null,
        onAdd = null, onMove = null,
    } = {}) {
        const items = initial.map((item) => ({ ...item }));

        container.classList.add("photo-tray");
        container.classList.toggle("is-single", !multiple);

        function preview(item) {
            if (item.url) return item.url;
            if (!item.preview) item.preview = URL.createObjectURL(item.file);
            return item.preview;
        }

        function forget(item) {
            if (item.preview) URL.revokeObjectURL(item.preview);
        }

        function draw() {
            const slots = items.map((item, index) => {
                const tile = `
                  <button type="button" class="photo-slot is-filled" data-photo-remove="${index}"
                          title="Remover" aria-label="Remover esta fotografia">
                    <img src="${escapeHtml(preview(item))}" alt="">
                    <span class="photo-slot-x disc" aria-hidden="true">${icon("x", "icon-sm")}</span>
                  </button>`;
                if (!onMove) return tile;

                // A sibling of the tile, not inside it: a button cannot hold another.
                return `
                  <div class="photo-tile">${tile}${index ? `
                    <button type="button" class="photo-slot-move" data-photo-move="${index}"
                            title="Passar para antes" aria-label="Passar esta fotografia para antes">
                      <span class="disc" aria-hidden="true">${icon("arrow-left", "icon-sm")}</span>
                    </button>` : ""}
                  </div>`;
            });

            if (multiple || items.length === 0) {
                slots.push(`
                  <label class="photo-slot" data-photo-empty>
                    <input type="file" accept="${ACCEPT}" capture="environment"
                           ${multiple ? "multiple" : ""} aria-label="Escolher fotografia">
                    <span class="photo-slot-prompt">
                      ${icon("camera", "icon-lg")}
                      <span>${escapeHtml(hint)}</span>
                    </span>
                  </label>`);
            }

            container.innerHTML = slots.join("");
        }

        async function accept(files, at = null) {
            const chosen = [...files].filter(acceptable);
            if (!chosen.length) return;

            if (onAdd) {
                container.classList.add("is-busy");
                try {
                    await onAdd(chosen);
                } catch (error) {
                    Notify.error(error.message);
                } finally {
                    container.classList.remove("is-busy");
                }
                return;
            }

            if (at !== null) {
                forget(items[at]);
                items[at] = { file: chosen[0] };
            } else if (multiple) {
                items.push(...chosen.map((file) => ({ file })));
            } else {
                items.forEach(forget);
                items.length = 0;
                items.push({ file: chosen[0] });
            }
            draw();
        }

        async function remove(index) {
            const item = items[index];
            if (item.id && onRemoveStored) {
                try {
                    if (await onRemoveStored(item) === false) return;
                } catch (error) {
                    Notify.error(error.message);
                    return;
                }
            }
            forget(item);
            items.splice(index, 1);
            draw();
        }

        // Swaps it with the one before; drawn at once, put back if the server refuses.
        async function moveEarlier(index) {
            const swap = () => {
                [items[index - 1], items[index]] = [items[index], items[index - 1]];
                draw();
            };
            swap();
            (container.querySelector(`[data-photo-move="${index - 1}"]`)
                ?? container.querySelector(`[data-photo-remove="${index - 1}"]`))?.focus();

            container.classList.add("is-busy");
            try {
                await onMove(items);
            } catch (error) {
                swap();
                Notify.error(error.message);
            } finally {
                container.classList.remove("is-busy");
            }
        }

        container.addEventListener("change", (event) => {
            const input = event.target.closest('input[type="file"]');
            if (input?.files?.length) accept(input.files);
        });

        container.addEventListener("click", (event) => {
            const move = event.target.closest("[data-photo-move]");
            if (move) return moveEarlier(Number(move.dataset.photoMove));

            const filled = event.target.closest("[data-photo-remove]");
            if (filled) remove(Number(filled.dataset.photoRemove));
        });

        container.addEventListener("dragover", (event) => {
            const slot = event.target.closest(".photo-slot");
            if (!slot) return;
            event.preventDefault();
            slot.classList.add("is-over");
        });

        container.addEventListener("dragleave", (event) => {
            event.target.closest(".photo-slot")?.classList.remove("is-over");
        });

        container.addEventListener("drop", (event) => {
            const slot = event.target.closest(".photo-slot");
            if (!slot) return;

            event.preventDefault();
            slot.classList.remove("is-over");
            const at = slot.dataset.photoRemove;
            accept(event.dataTransfer.files, at === undefined ? null : Number(at));
        });

        draw();

        return {
            files: () => items.filter((item) => item.file).map((item) => item.file),
        };
    }

    return { mount };
})();
