import { API, request } from "../../core/api.js";
import { Notify } from "../../core/notify.js";
import { PhotoPicker } from "../../core/photo-picker.js";
import { escapeHtml } from "../../core/html.js";
import { formDialog, missing } from "../../core/modal.js";
import { colorSetChoice, filled, save } from "../format.js";

function markup(collection) {
    return `
    <form id="collection-form" data-collection-id="${collection?.id ?? ""}">
      <div class="row g-3">
        <div class="col-md">
          <div class="mb-3">
            <label class="form-label fs-7" for="cof-name">Nome</label>
            <input class="form-control" id="cof-name" name="name" required maxlength="180"
                   value="${escapeHtml(collection?.name ?? "")}" placeholder="Filigrana">
          </div>

          <div>
            <label class="form-label fs-7" for="cof-description">Descrição</label>
            <textarea class="form-control" id="cof-description" name="description" rows="6"
                      placeholder="O que reúne esta coleção."
                      >${escapeHtml(collection?.description ?? "")}</textarea>
          </div>
        </div>

        <div class="col-md">
          <label class="form-label fs-7">Capa</label>
          <div id="cof-cover"></div>
          <p class="help mb-0">
            A fotografia que representa a coleção no catálogo. jpg, png ou webp,
            até 5 MB.
          </p>
        </div>
      </div>

      <div class="mt-3">
        <label class="form-label fs-7">Conjuntos de cores</label>
        <div class="d-flex flex-wrap gap-1" id="cof-sets"></div>
        <p class="help mb-0">
          As combinações em que esta coleção se faz. Um conjunto pode estar em
          várias coleções — escolher um aqui não o tira de nenhuma.
        </p>
      </div>
    </form>`;
}

function drawColorSets(dialog, collection, colorSets) {
    const isMine = (set) =>
        Boolean(collection) &&
        (set.collections ?? []).some((c) => c.id === collection.id);

    const rank = (set) => (isMine(set) ? 0 : 1);

    dialog.querySelector("#cof-sets").innerHTML = [...colorSets]
        .sort((a, b) => rank(a) - rank(b) || a.name.localeCompare(b.name, "pt"))
        .map((set) => {
            const mine = isMine(set);
            const others = (set.collections ?? [])
                .filter((c) => c.id !== collection?.id)
                .map((c) => c.name);
            return colorSetChoice(set, mine, others.length ? `${set.name} — também em ${others.join(", ")}` : set.name);
        })
        .join("");
}

function wireCover(dialog, collection, after) {
    return PhotoPicker.mount(dialog.querySelector("#cof-cover"), {
        initial: collection?.image_url
            ? [{ id: collection.id, url: collection.image_url }]
            : [],
        onRemoveStored: async () => {
            await request(API.collections.cover(collection.id), {
                method: "DELETE",
                fallback: "Não conseguimos remover a capa. Tente outra vez daqui a pouco.",
            });
            Notify.success("Capa removida.");
            await after();
        },
    });
}

export function openCollectionForm({ collection = null, colorSets, after }) {
    let cover;

    formDialog({
        id: "formModal",
        title: collection ? "Editar coleção" : undefined,
        body: markup(collection),
        submitLabel: collection ? "Guardar alterações" : "Criar coleção",
        afterRender: (dialog) => {
            drawColorSets(dialog, collection, colorSets);
            cover = wireCover(dialog, collection, after);
        },
        onSubmit: async (dialog) => {
            const data = new FormData(dialog.querySelector("#collection-form"));
            const sets = data.getAll("color_set_ids").map(Number);
            data.delete("color_set_ids");
            const payload = filled(data);

            if (!payload.name) throw missing("name", "Falta o nome da coleção.");
            if (collection?.image_url) payload.image_url = collection.image_url;

            const saved = await save(API.collections, collection?.id, payload, "uma coleção");

            await request(API.collections.colorSets(saved.id), {
                method: "PUT",
                body: { color_set_ids: sets },
                fallback: "Os conjuntos de cores não ficaram guardados. Tente outra vez daqui a pouco.",
            });

            const [file] = cover.files();
            if (file) {
                const form_ = new FormData();
                form_.append("file", file);
                await request(API.collections.cover(saved.id), {
                    method: "POST",
                    body: form_,
                    fallback: "A capa não ficou guardada. Tente outra vez daqui a pouco.",
                });
            }

            return saved;
        },
        success: collection ? undefined : "Coleção criada.",
        after,
    });
}
