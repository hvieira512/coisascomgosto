import { API, list, request } from "../../core/api.js";
import { Notify } from "../../core/notify.js";
import { confirmDialog, confirmItem, formDialog, modal } from "../../core/modal.js";
import { stepDialog } from "../../core/steps.js";
import { escapeHtml, icon } from "../../core/html.js";
import { dateParts, stateChip } from "./dates.js";
import { emptyState, onRowClick, plural, rowMenu } from "../format.js";

function eventRow(event) {
    const { days, month } = dateParts(event);
    const link = event.url
        ? `<a href="${escapeHtml(event.url)}" target="_blank" rel="noopener">Ligação da feira</a>`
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
        ${rowMenu("event", event.id, event.name, { deleteLabel: "Apagar feira…" })}
      </li>`;
}

function renderStore(events) {
    const latest = events[0];
    document.getElementById("event-store").hidden = !latest;
    if (!latest) return;

    const { days, month } = dateParts(latest, { long: true });
    document.getElementById("event-store-preview").innerHTML = `
        <b class="fs-2 text-primary tabular lh-1">${days}</b>
        <span><span class="d-block fs-8">${month}</span>
              <span class="d-block fw-bold text-body">${escapeHtml(latest.name)}</span></span>`;
}

async function loadEvents() {
    let events;
    try {
        events = await list(API.events.list, "events", { fallback: "Erro ao buscar feiras." });
    } catch (error) {
        Notify.error(error.message);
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
            title: "Ainda sem feiras",
            text: "Junte a primeira com «Nova feira». Aparece em «Onde já estivemos», na página inicial da loja.",
        })}</ul>`;

    renderStore(events);
    document.getElementById("event-count").textContent =
        `${plural(events.length, "feira", "feiras")} · Aparecem em «Onde já estivemos», na página inicial da loja.`;
}

const EVENT_STEPS = ["Quando", "Detalhes"];

function eventForm(event = null) {
    return `
    <form id="event-form" data-event-id="${event?.id ?? ""}">
      <div data-step="when">
        <div class="mb-3">
          <label class="form-label fs-7" for="ef-name">Nome</label>
          <input class="form-control" id="ef-name" name="name" required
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

    if (!name.trim()) throw new Error("O nome é obrigatório.");
    if (!starts_on) throw new Error("A data de início é obrigatória.");
    if (ends_on && ends_on < starts_on) {
        throw new Error("O fim não pode ser anterior ao início.");
    }
}

async function submitEventForm(modalId) {
    const form = modal(modalId).querySelector("#event-form");
    const id = form.dataset.eventId;
    const payload = Object.fromEntries(
        [...new FormData(form)].map(([field, raw]) => [field, raw.trim()]).filter(([, value]) => value)
    );

    if (!payload.name) throw new Error("O nome é obrigatório.");
    if (!payload.starts_on) throw new Error("A data de início é obrigatória.");
    if (payload.ends_on && payload.ends_on < payload.starts_on) {
        throw new Error("O fim não pode ser anterior ao início.");
    }

    await request(id ? API.events.update(id) : API.events.create, {
        method: id ? "PUT" : "POST",
        body: payload,
        fallback: "Não foi possível guardar.",
    });
}

async function openEdit(id) {
    const event = await getEvent(id);

    formDialog({
        id: "editEventModal",
        body: eventForm(event),
        submitLabel: "Guardar alterações",
        onSubmit: () => submitEventForm("editEventModal"),
        success: "Feira actualizada.",
        after: loadEvents,
    });
}

function openCreate(id) {
    stepDialog({
        id,
        body: eventForm(),
        titles: EVENT_STEPS,
        validate: [validateWhen, validateWhen],
        finishLabel: "Criar feira",
        onFinish: () => submitEventForm(id),
        success: "Feira criada.",
        after: loadEvents,
    });
}

const getEvent = (id) =>
    request(API.events.get(id), { fallback: "Feira não encontrada." });

async function openDelete(id) {
    const event = await getEvent(id);

    const { days, month } = dateParts(event);

    confirmDialog({
        id: "deleteEventModal",
        title: "Apagar esta feira?",
        body: `${confirmItem(`<span class="dash-date"><b>${days}</b><span>${month}</span></span>`,
                             escapeHtml(event.name), escapeHtml(event.location ?? ""))}
               <p class="text-body-secondary mb-0">Deixa de aparecer em «Onde já estivemos», na
                 página inicial da loja.</p>`,
        confirmLabel: "Apagar feira",
        onConfirm: () => request(API.events.delete(id),
                                { method: "DELETE", fallback: "Não foi possível apagar." }),
        success: "Feira apagada.",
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
