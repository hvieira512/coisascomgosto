import { Notify } from "./notify.js";

function query(path, params) {
    const url = new URL(path, window.location.origin);

    for (const [key, value] of Object.entries(params)) {
        if (Array.isArray(value)) value.forEach((one) => url.searchParams.append(key, one));
        else if (value !== null && value !== undefined && value !== "") {
            url.searchParams.set(key, value);
        }
    }
    return url;
}

// A prerendered dashboard page (see layouts/dashboard) may never be shown, or
// be shown minutes later: its data is asked for once the owner is looking.
const shown = document.prerendering
    ? new Promise((resolve) => document.addEventListener("prerenderingchange", resolve, { once: true }))
    : null;

export async function request(url, { method = "GET", body, params, fallback, partial = false } = {}) {
    await shown;
    // The header is what proves to AuthenticateApi that a write came from our
    // own code and not from a cross-site form using the session cookie.
    const options = { method, headers: { "X-Requested-With": "fetch" } };
    if (params) url = query(url, params);

    if (body instanceof FormData) {
        // No Content-Type: the browser has to set the multipart boundary itself.
        options.body = body;
    } else if (body !== undefined) {
        options.headers["Content-Type"] = "application/json";
        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options).catch(() => {
        throw new Error(fallback || "Sem ligação ao servidor.");
    });

    if (response.status === 401 && window.location.pathname.startsWith("/dashboard")) {
        // Reloading would throw away whatever is being typed. Signing in in
        // another tab renews the cookie, and Guardar here then just works.
        Notify.error("A sessão terminou. Entre de novo noutro separador e volte a guardar — o que escreveu continua aqui.",
                     { href: "/auth", label: "Entrar de novo" });
        // Empty, so the caller's own toast stays silent and its dialog stays open.
        const error = new Error("");
        error.status = 401;
        throw error;
    }

    if (!response.ok) {
        const payload = await response.json().catch(() => ({}));
        // A 400 without field errors is UploadError, the one server text written
        // in Portuguese for the owners; the rest is English, so the caller's words win.
        const forOwners = response.status === 400 && !payload.errors && payload.message;
        const error = new Error(forOwners || fallback || payload.message || "Não conseguimos terminar. Tente outra vez daqui a pouco.");
        error.status = response.status;
        error.errors = payload.errors;
        throw error;
    }

    if (response.status === 204) return null;

    const payload = await response.json().catch(() => null);
    if (!partial) assertWholeList(url, payload);
    return payload;
}

function assertWholeList(url, payload) {
    const envelope = payload?.pagination;
    if (!envelope) return;

    const received = envelope.page * envelope.limit;
    if (envelope.total <= received) return;
    if (new URL(url, window.location.origin).searchParams.has("page")) return;

    throw new Error(
        `${url} answered ${received} of ${envelope.total} records. This screen ` +
        `works out its counts and filters from the whole list, so it would be ` +
        `built on part of one. The API caps limit at 100: this now needs a ` +
        `server-side filter or real pagination.`
    );
}

/** The whole list, however many pages the API cuts it into. */
export async function list(url, key, { fallback, orEmpty = false, limit = 100 } = {}) {
    const page = (n) => request(url, { params: { page: n, limit }, fallback });

    try {
        const first = await page(1);
        const rest = await Promise.all(
            Array.from({ length: (first.pagination?.pages ?? 1) - 1 }, (_, i) => page(i + 2)),
        );
        return [first, ...rest].flatMap((payload) => payload[key] ?? []);
    } catch (error) {
        if (!orEmpty) throw error;
        return [];
    }
}

// Collection paths carry a trailing slash, which the API ignores.
export const API = {
    materials: {
        list: "/api/materials/",
        create: "/api/materials/",
        update: (id) => `/api/materials/${id}`,
        delete: (id) => `/api/materials/${id}`,
    },
    products: {
        list: "/api/products/",
        get: (id) => `/api/products/${id}`,
        create: "/api/products/",
        update: (id) => `/api/products/${id}`,
        delete: (id) => `/api/products/${id}`,
        facets: "/api/products/facets",
        variants: (id) => `/api/products/${id}/variants`,
        variant: (id, variantId) => `/api/products/${id}/variants/${variantId}`,
        uploadImage: (id) => `/api/products/${id}/images/upload`,
        image: (id, imageId) => `/api/products/${id}/images/${imageId}`,
    },
    productTypes: {
        list: "/api/product-types/",
        create: "/api/product-types/",
        update: (id) => `/api/product-types/${id}`,
        delete: (id) => `/api/product-types/${id}`,
    },
    collections: {
        list: "/api/collections/",
        create: "/api/collections/",
        update: (id) => `/api/collections/${id}`,
        delete: (id) => `/api/collections/${id}`,
        cover: (id) => `/api/collections/${id}/cover`,
        colorSets: (id) => `/api/collections/${id}/color-sets`,
    },
    colorSets: {
        list: "/api/color-sets/",
        create: "/api/color-sets/",
        update: (id) => `/api/color-sets/${id}`,
        delete: (id) => `/api/color-sets/${id}`,
    },
    colors: {
        list: "/api/colors/",
        create: "/api/colors/",
        update: (id) => `/api/colors/${id}`,
        delete: (id) => `/api/colors/${id}`,
    },
    sizes: {
        list: "/api/sizes/",
    },
    events: {
        list: "/api/events/",
        get: (id) => `/api/events/${id}`,
        create: "/api/events/",
        update: (id) => `/api/events/${id}`,
        delete: (id) => `/api/events/${id}`,
        photos: (id) => `/api/events/${id}/photos`,
        photo: (id, photoId) => `/api/events/${id}/photos/${photoId}`,
        photoOrder: (id) => `/api/events/${id}/photos/order`,
    },
    auth: {
        login: "/api/auth/login",
    },
    analytics: {
        overview: "/api/analytics/overview",
    },
    contacts: {
        get: "/api/contacts/",
        update: "/api/contacts/",
    },
};
