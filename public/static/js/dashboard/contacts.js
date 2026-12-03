import { API, request } from "../core/api.js";
import { Notify } from "../core/notify.js";
import { escapeHtml, icon } from "../core/html.js";
import { submitting } from "../core/modal.js";

const FIELDS = [
    "address", "maps_url", "email", "whatsapp", "facebook_url", "instagram_url", "seller_name", "seller_nif",
];

// app/Rules/PortugueseNif.php, so a wrong digit is caught before the save.
const validNif = (nif) => {
    if (!/^\d{9}$/.test(nif)) return false;
    const sum = [...nif.slice(0, 8)].reduce((total, digit, i) => total + digit * (9 - i), 0);
    const check = 11 - (sum % 11);
    return Number(nif[8]) === (check >= 10 ? 0 : check);
};

const nifValue = () => field("seller_nif").value.replace(/\s/g, "");

// resources/views/store/components/footer.blade.php draws the same line.
const legalLine = () => [
    "CoisasComGosto®",
    field("seller_name").value.trim(),
    nifValue() && `NIF ${nifValue()}`,
    field("address").value.trim(),
].filter(Boolean).join(" · ");

const field = (name) => document.getElementById(`cf-${name}`);
let saved = {};

const whatsappUrl = (number) => {
    const digits = String(number ?? "").replace(/\D/g, "");
    return digits ? `https://wa.me/${digits}` : "";
};

const socialHandle = (url) => {
    const path = String(url ?? "").replace(/^https?:\/\/[^/]+/i, "").split("?")[0];
    const handle = path.replace(/^\/+|\/+$/g, "").split("/").pop();
    return handle || url;
};

// "939320334" as it is read aloud: 939 320 334.
const spaced = (number) => String(number).replace(/\D/g, "").replace(/(\d{3})(?=\d)/g, "$1 ");

function renderPreview() {
    const address = field("address").value.trim();
    const maps = field("maps_url").value.trim();
    const rows = [
        ["message-circle", "WhatsApp", spaced(field("whatsapp").value)],
        ["mail", "E-mail", field("email").value],
        ["at-sign", "Instagram", socialHandle(field("instagram_url").value)],
        ["at-sign", "Facebook", socialHandle(field("facebook_url").value)],
    ].filter(([, , value]) => String(value ?? "").trim());

    document.getElementById("contact-preview").innerHTML = `
        <p class="d-flex align-items-center gap-2 fw-bold text-primary mb-1">
          <img src="/static/img/logo.png" alt="" width="32" height="32" class="rounded-circle">Coisas com Gosto</p>
        <p class="fs-7 text-body-secondary">Viana do Castelo · feito à mão</p>
        ${address ? `<p class="mb-1">${escapeHtml(address)}</p>` : ""}
        ${address && /^https?:\/\//i.test(maps) ? `<p class="mb-3"><a class="fw-bold fs-7" href="${escapeHtml(maps)}" target="_blank"
            rel="noopener">Ver no mapa ${icon("external-link", "icon-sm")}</a></p>` : ""}
        ${rows.map(([name, label, value]) => `
          <div class="dash-preview-row">
            <span class="disc disc-md disc-calm">${icon(name)}</span>
            <span class="min-w-0"><small>${label}</small>
              <span class="d-block fw-medium text-break">${escapeHtml(String(value).trim())}</span></span>
          </div>`).join("")}
        ${address || rows.length ? "" : `<p class="text-body-secondary fs-7 mb-0">Sem contactos preenchidos.</p>`}
        <p class="fs-7 text-body-secondary border-top pt-3 mt-3 mb-0">${escapeHtml(legalLine())}</p>`;

    const nif = field("seller_nif");
    nif.setCustomValidity(nif.value.trim() && !validNif(nifValue())
        ? "NIF inválido: confirme os nove algarismos." : "");

    const number = field("whatsapp").value;
    document.getElementById("cf-whatsapp-preview").innerHTML = number
        ? `Abre <a href="${whatsappUrl(number)}" target="_blank" rel="noopener">${whatsappUrl(number).replace("https://", "")}</a>`
        : "Só dígitos; o link wa.me é gerado.";

    const dirty = FIELDS.some((name) => field(name).value.trim() !== (saved[name] ?? ""));
    document.getElementById("contact-reset").disabled = !dirty;
    document.getElementById("contact-state").textContent =
        dirty ? "Alterações por guardar" : "Sem alterações por guardar";
}

function fill(contact) {
    FIELDS.forEach((name) => {
        field(name).value = contact[name] ?? "";
    });
    renderPreview();
}

async function load() {
    try {
        saved = await request(API.contacts.get,
                             { fallback: "Não conseguimos abrir os contactos. Veja se a internet está ligada e recarregue a página." });
    } catch (error) {
        Notify.error(error.message);
        return;
    }
    fill(saved);
}

function save(event) {
    event.preventDefault();

    return submitting(document.getElementById("contact-save"), async () => {
        const payload = {};
        FIELDS.forEach((name) => {
            const value = name === "seller_nif" ? nifValue() : field(name).value.trim();
            if (value) payload[name] = value;
        });

        saved = await request(API.contacts.update, {
            method: "PUT",
            body: payload,
            fallback: "Não ficou guardado. O que escreveu continua aqui: tente outra vez daqui a pouco.",
        });
        fill(saved);
        Notify.success("Pronto, ficou guardado. A loja já mostra a versão nova.");
    });
}

document.getElementById("contact-form").addEventListener("submit", save);
document.getElementById("contact-form").addEventListener("input", renderPreview);
document.getElementById("contact-reset").addEventListener("click", () => fill(saved));

load();
