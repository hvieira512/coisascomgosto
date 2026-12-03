import { API, list, request } from "../../core/api.js";
import { Notify } from "../../core/notify.js";
import { confirmDialog, confirmItem, formDialog, missing, modal } from "../../core/modal.js";
import { PhotoPicker } from "../../core/photo-picker.js";
import { stepDialog } from "../../core/steps.js";
import { escapeHtml, icon } from "../../core/html.js";
import { dateParts, stateChip } from "./dates.js";
import { emptyState, loadFailed, onRowClick, plural, rowMenu } from "../format.js";

function eventRow(event) {
    const { days, month } = dateParts(event);
    const link = event.url
        ? `<a href="${escapeHtml(event.url)}" target="_blank" rel="noopener">Ligação do evento</a>`
        : "";

    return `
      <li class="dash-row" data-event-id="${event.id}">
        <span class="dash-date"><b>${days}</b><span>${month}</span></span>
        <div class="min-w-0">
          <span class="dash-row-name">${escapeHtml(event.name)}</span>
          ${event.location
              ? `<span class="dash-row-sub">${icon("map-pin", "icon-sm")} ${escapeHtml(event.location)}</span>` : ""}
          ${event.description || link
              ? `<span class="dash-row-sub dash-row-wide">${[escapeHtml(event.description ?? ""), link]
                    .filter(Boolean).join(" · ")}</span>` : ""}
        </div>
        <div>${stateChip(event)}</div>
        ${rowMenu("event", event.id, event.name, { deleteLabel: "Apagar evento…" })}
      </li>`;
}

// Drawn by the shop's own template, so it groups the years and names the town as the home page does.
async function renderStore(events) {
    document.getElementById("event-store").hidden = !events.length;
    if (!events.length) return;

    const response = await fetch("/dashboard/events/preview", { headers: { Accept: "text/html" } });
    if (response.ok) document.getElementById("event-store-preview").innerHTML = await response.text();
}

async function loadEvents() {
    let events;
    try {
        events = await list(API.events.list, "events", { fallback: "Não conseguimos abrir os eventos." });
    } catch (error) {
        loadFailed(document.getElementById("event-rows"), error, loadEvents);
        return;
    }

    const years = new Map();
    events.forEach((event) => {
        const year = dateParts(event).year;
        years.set(year, [...(years.get(year) ?? []), event]);
    });

    document.getElementById("event-rows").innerHTML = events.length
        ? [...years].map(([year, those]) => `
            <h2 class="eyebrow mt-3">${year}</h2>
            <ul class="dash-rows" style="--dash-cols: var(--event-cols)">${those.map(eventRow).join("")}</ul>`).join("")
        : `<ul class="dash-rows">${emptyState({
            icon: "calendar",
            title: "Ainda sem eventos.",
            text: "Quando forem a uma feira, juntem-na aqui com «Novo evento»: aparece na página inicial, em “Por onde andamos”.",
        })}</ul>`;

    renderStore(events);
    document.getElementById("event-count").textContent =
        `${plural(events.length, "evento", "eventos")} · Aparecem na página inicial da loja.`;
}

const EVENT_STEPS = ["Quando", "Detalhes"];

function eventForm(event = null) {
    return `
    <form id="event-form" data-event-id="${event?.id ?? ""}">
      <div data-step="when">
        <div class="mb-3">
          <label class="form-label fs-7" for="ef-name">Nome</label>
          <input class="form-control" id="ef-name" name="name" required maxlength="180"
                 value="${escapeHtml(event?.name ?? "")}"
                 placeholder="Feira de Artesanato da Romaria d'Agonia">
        </div>

        <div class="row g-3">
          <div class="col">
            <label class="form-label fs-7" for="ef-starts">Início</label>
            <input class="form-control" id="ef-starts" name="starts_on" type="date" required
                   value="${escapeHtml(event?.starts_on ?? "")}">
          </div>
          <div class="col">
            <label class="form-label fs-7" for="ef-ends">Fim</label>
            <input class="form-control" id="ef-ends" name="ends_on" type="date"
                   value="${escapeHtml(event?.ends_on ?? "")}">
            <p class="help mb-0">Deixe vazio se for de um só dia.</p>
          </div>
        </div>
      </div>

      <div data-step="details">
        <div class="mb-3">
          <label class="form-label fs-7" for="ef-location">Local</label>
          <input class="form-control" id="ef-location" name="location"
                 value="${escapeHtml(event?.location ?? "")}"
                 placeholder="Jardim Público, Viana do Castelo">
        </div>

        <div class="mb-3">
          <label class="form-label fs-7" for="ef-description">Descrição</label>
          <textarea class="form-control" id="ef-description" name="description" rows="2"
                    >${escapeHtml(event?.description ?? "")}</textarea>
        </div>

        <div>
          <label class="form-label fs-7" for="ef-url">Ligação</label>
          <input class="form-control" id="ef-url" name="url" value="${escapeHtml(event?.url ?? "")}"
                 placeholder="https://...">
        </div>
      </div>
    </form>`;
}

function validateWhen(root) {
    const { name, starts_on, ends_on } = Object.fromEntries(new FormData(root.querySelector("#event-form")));

    if (!name.trim()) throw missing("name", "Falta o nome do evento.");
    if (!starts_on) throw missing("starts_on", "Falta o primeiro dia.");
    if (ends_on && ends_on < starts_on) {
        throw missing("ends_on", "O último dia vem antes do primeiro. Troque as datas.");
    }
}

async function submitEventForm(modalId) {
    validateWhen(modal(modalId));
    const form = modal(modalId).querySelector("#event-form");
    const id = form.dataset.eventId;
    const payload = Object.fromEntries(
        [...new FormData(form)].map(([field, raw]) => [field, raw.trim()]).filter(([, value]) => value)
    );

    await request(id ? API.events.update(id) : API.events.create, {
        method: id ? "PUT" : "POST",
        body: payload,
        fallback: "Não ficou guardado. O que escreveu continua aqui: tente outra vez daqui a pouco.",
    });
}

const photosBlock = `
    <div class="mt-4">
      <span class="form-label fs-7 d-block">Fotografias</span>
      <p class="help mt-0">Aparecem com o evento na página inicial, por esta ordem. Ficam guardadas
        logo que as escolhe.</p>
      <div id="ef-photos"></div>
    </div>`;

// Each change is saved as it is made, then the tray is drawn again from what the server holds.
function mountPhotos(host, event) {
    host.innerHTML = "<div></div>";
    PhotoPicker.mount(host.firstElementChild, {
        multiple: true,
        hint: "Arraste, escolha ou tire",
        initial: event.photos.map(({ id, url }) => ({ id, url })),
        onAdd: async (files) => {
            try {
                for (const file of files) {
                    const body = new FormData();
                    body.append("file", file);
                    await request(API.events.photos(event.id), {
                        method: "POST", body, fallback: "Esta fotografia não ficou guardada. Tente outra vez daqui a pouco.",
                    });
                }
            } finally {
                mountPhotos(host, await getEvent(event.id));
                loadEvents();
            }
        },
        onRemoveStored: async (photo) => {
            await request(API.events.photo(event.id, photo.id),
                          { method: "DELETE", fallback: "Não conseguimos remover a fotografia. Tente outra vez daqui a pouco." });
            loadEvents();
        },
        onMove: async (photos) => {
            await request(API.events.photoOrder(event.id), {
                method: "PUT", body: { ids: photos.map((photo) => photo.id) },
                fallback: "A nova ordem não ficou guardada. Tente outra vez daqui a pouco.",
            });
            loadEvents();
        },
    });
}

async function openEdit(id) {
    const event = await getEvent(id);

    formDialog({
        id: "editEventModal",
        body: eventForm(event) + photosBlock,
        submitLabel: "Guardar alterações",
        onSubmit: () => submitEventForm("editEventModal"),
        success: "Pronto, ficou guardado. A loja já mostra a versão nova.",
        after: loadEvents,
        afterRender: (root) => mountPhotos(root.querySelector("#ef-photos"), event),
    });
}

function openCreate(id) {
    stepDialog({
        id,
        body: eventForm(),
        titles: EVENT_STEPS,
        validate: [validateWhen, validateWhen],
        finishLabel: "Criar evento",
        onFinish: () => submitEventForm(id),
        success: "Evento juntado. Já aparece em “Por onde andamos”, na página inicial.",
        after: loadEvents,
    });
}

const getEvent = (id) =>
    request(API.events.get(id), { fallback: "Evento não encontrado." });

async function openDelete(id) {
    const event = await getEvent(id);

    const { days, month } = dateParts(event);

    confirmDialog({
        id: "deleteEventModal",
        title: "Apagar este evento?",
        body: `${confirmItem(`<span class="dash-date"><b>${days}</b><span>${month}</span></span>`,
                             escapeHtml(event.name), escapeHtml(event.location ?? ""))}
               <p class="text-body-secondary mb-0">Deixa de aparecer na
                 página inicial da loja.</p>`,
        confirmLabel: "Apagar evento",
        onConfirm: () => request(API.events.delete(id),
                                { method: "DELETE", fallback: "Não conseguimos apagar. Tente outra vez daqui a pouco." }),
        success: "O evento saiu da loja.",
        after: loadEvents,
    });
}

const failed = (e) => Notify.error(e.message);

onRowClick(document.getElementById("event-rows"), "event", {
    edit: (id) => openEdit(id).catch(failed),
    delete: (id) => openDelete(id).catch(failed),
});

document.getElementById("new-event")
    ?.addEventListener("click", () => openCreate("newEventModal"));

loadEvents();
