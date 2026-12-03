import { API, request } from "../../core/api.js";
import { escapeHtml, icon } from "../../core/html.js";
import { nameTaken } from "../format.js";
import { reference } from "./reference.js";
import { missing } from "../../core/modal.js";

const option = (value, label, selected) =>
    `<option value="${value}"${String(selected) === String(value) ? " selected" : ""}>${escapeHtml(label)}</option>`;

const chip = (name, id, label, checked) => `
    <label class="choice-chip">
      <input class="form-check-input" type="checkbox" name="${name}" value="${id}"${checked ? " checked" : ""}>
      ${escapeHtml(label)}
    </label>`;

/* A collection gathers colour sets, so a piece is in one because one of its
   colourways is — never because this form said so. The form reports what the
   colours already say and points at where it is decided. */
const collectionsNote = (product) => {
    const names = (product.collections ?? []).map((c) => escapeHtml(c.name));

    return `
      <div class="card p-3 mb-3">
        <p class="eyebrow mb-1">Coleções</p>
        <p class="fw-bold mb-1">${names.length ? names.join(" · ") : "Em nenhuma"}</p>
        <p class="help mb-0">Vêm das cores desta peça. Mudam-se em
          <a href="/dashboard/colors">Cores</a>, no conjunto.</p>
      </div>`;
};

async function identityFields(product) {
    const { types } = await reference();

    return `
        <div class="mb-3">
          <label class="form-label" for="pf-name">Nome</label>
          <input class="form-control" id="pf-name" name="name" required maxlength="180"
                 value="${escapeHtml(product?.name ?? "")}" placeholder="Caixa Redonda Filigrana">
          <p class="help mb-0">Como aparece na loja. A forma vai no nome — "Caixa rectangular".</p>
        </div>

        <div class="mb-3">
          <label class="form-label" for="pf-type">Tipo</label>
          <select class="form-select" id="pf-type" name="type_id" required>
            <option value="">Escolher…</option>
            ${types.map((t) => option(t.id, t.name, product?.type?.id)).join("")}
          </select>
          <p class="help mb-0">A família da peça — Caixa, Moldura, Coração.</p>
        </div>`;
}

/** The first step of Nova peça: only what a piece cannot exist without. */
export const newProductStep = async () => `
    <form id="product-form" data-product-id="" data-step="identity">
      ${await identityFields()}
      <div class="dash-info">
        <span class="disc disc-sm disc-calm">${icon("info")}</span>
        <span>Só isto é preciso para criar a peça. Descrição, materiais, tamanhos e
          fotografias pedem-se depois, quando a peça abre para editar.</span>
      </div>
    </form>`;

/** Every field, for the editor's Detalhes tab. */
export async function productForm(product) {
    const { materials, sizes } = await reference();
    const chosenSizes = new Set((product.sizes ?? []).map((s) => s.id));
    const chosenMaterials = new Set((product.materials ?? []).map((m) => m.id));

    return `
    <form id="product-form" data-product-id="${product.id}">
      ${await identityFields(product)}

      <div class="mb-3">
        <label class="form-label" for="pf-description">Descrição</label>
        <textarea class="form-control" id="pf-description" name="description" rows="3"
                  placeholder="Como é a peça, numa linha.">${escapeHtml(product.description ?? "")}</textarea>
      </div>

      <fieldset class="mb-3">
        <legend class="form-label">De que é feita</legend>
        <div class="choice-chips" id="pf-materials">
          ${materials.map((m) => chip("material_ids", m.id, m.name, chosenMaterials.has(m.id))).join("")}
        </div>
        <p class="help mb-0">Quase sempre uma só. Escolha mais do que uma quando a peça as junta.</p>
      </fieldset>

      <fieldset class="mb-3">
        <legend class="form-label">Tamanhos</legend>
        <div class="choice-chips" id="pf-sizes">
          ${sizes.map((s) => chip("size_ids", s.id, s.name, chosenSizes.has(s.id))).join("")}
        </div>
        <p class="help mb-0">Deixe vazio se a peça só se faz num tamanho.</p>
      </fieldset>

      ${collectionsNote(product)}
    </form>`;
}

export function validateIdentity(root) {
    const data = new FormData(root.querySelector("#product-form"));
    if (!data.get("name").trim()) throw missing("name", "Falta o nome da peça.");
    if (!data.get("type_id")) throw missing("type_id", "Falta escolher o tipo.");
}

/** Creates the piece from the first step, or saves every field of the editor's. */
export async function submitProductForm(root = document) {
    const form = root.querySelector("#product-form");
    const id = form.dataset.productId;
    const data = new FormData(form);
    const details = form.querySelector("#pf-materials") !== null;

    validateIdentity(root);
    const payload = {
        name: data.get("name").trim(),
        description: "",
        type_id: Number(data.get("type_id")),
    };

    if (details) {
        payload.description = data.get("description").trim();
        // Always sent, empty included: this replaces what the piece was made of,
        // so unticking every chip has to mean "unclassified" rather than
        // "leave it alone".
        payload.material_ids = data.getAll("material_ids").map(Number);
        payload.size_ids = data.getAll("size_ids").map(Number);
    }

    let saved;
    try {
        saved = await request(id ? API.products.update(id) : API.products.create, {
            method: id ? "PUT" : "POST",
            body: payload,
            fallback: "Não ficou guardado. O que escreveu continua aqui: tente outra vez daqui a pouco.",
        });
    } catch (error) {
        throw nameTaken(error, "uma peça");
    }

    // A retry after a later step fails (the colours of a new piece) updates it rather than making another.
    const productId = id || saved.id;
    form.dataset.productId = productId;

    return productId;
}
