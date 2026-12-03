import { API, request } from "../../core/api.js";

export async function uploadImage(productId, { file, variantId, alt }) {
    const body = new FormData();
    body.append("file", file);
    body.append("variant_id", variantId);
    if (alt) body.append("alt", alt);

    await request(API.products.uploadImage(productId), {
        method: "POST",
        body,
        fallback: "Esta fotografia não ficou guardada. Tente outra vez daqui a pouco.",
    });
}

export async function removeImage(productId, imageId) {
    await request(API.products.image(productId, imageId), {
        method: "DELETE",
        fallback: "Não conseguimos remover a fotografia. Tente outra vez daqui a pouco.",
    });
}
