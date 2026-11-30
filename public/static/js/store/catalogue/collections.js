import { escapeHtml, icon } from "../../core/html.js";

const pieces = (n) => `${n} ${n === 1 ? "peça" : "peças"}`;

function tile({ id, name, description, photo, count }) {
    const art = photo ? `<img src="${escapeHtml(photo)}" alt="" loading="lazy">` : "";

    return `
      <div class="col">
        <a class="photo-card collection-tile h-100" href="/products?collection_id=${id}"
           data-collection-id="${id}" data-collection-name="${escapeHtml(name)}">
          <span class="photo-card-media">${art}</span>
          <span class="collection-tile-line">
            <span class="photo-card-name collection-tile-name">${escapeHtml(name)}</span>
            <span class="photo-card-sub tabular text-nowrap">${pieces(count)}</span>
          </span>
          ${description ? `<span class="collection-tile-text">${escapeHtml(description)}</span>` : ""}
        </a>
      </div>`;
}

// The last tile opens everything, which is how a piece filed under no
// collection is reached.
const allTile = (count, photos) => `
      <div class="col">
        <a class="photo-card photo-card-all collection-tile h-100" href="/products?all=1" data-collection-all>
          ${photos.length === 6
              ? `<span class="photo-mosaic photo-mosaic-6 d-none d-lg-grid">${photos.map((url) => `<img src="${escapeHtml(url)}" alt="" loading="lazy">`).join("")}</span>`
              : ""}
          <span class="collection-tile-line align-items-center mt-auto">
            <span class="photo-card-name collection-tile-name">Todas as peças</span>
            <span class="disc disc-arrow">${icon("arrow-right")}</span>
          </span>
          <span class="photo-card-sub">${pieces(count)}, de todas as colecções</span>
        </a>
      </div>`;

const skeletonTile = `
      <div class="col">
        <span class="placeholder placeholder-tile"></span>
      </div>`;

export function mountCollections(onOpen) {
    const root = document.getElementById("collection-grid");

    root.addEventListener("click", (event) => {
        const chosen = event.target.closest("a[data-collection-id], a[data-collection-all]");
        if (!chosen || event.metaKey || event.ctrlKey || event.shiftKey) return;

        event.preventDefault();
        onOpen(chosen.dataset.collectionId ?? null, chosen.dataset.collectionName ?? null);
    });

    return {
        skeleton() {
            root.classList.add("placeholder-glow");
            root.innerHTML = skeletonTile.repeat(6);
        },

        render(collections, counts, total, photos) {
            root.classList.remove("placeholder-glow");
            root.innerHTML = collections
                .filter((collection) => (counts.get(collection.id) ?? 0) > 0)
                .map((collection) => tile({
                    id: collection.id,
                    name: collection.name,
                    description: collection.description,
                    photo: collection.image_url || collection.borrowed_image_url,
                    count: counts.get(collection.id),
                }))
                .join("") + (total > 0 ? allTile(total, photos) : "");
        },
    };
}
