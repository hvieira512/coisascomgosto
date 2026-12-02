export const escapeHtml = (value) =>
    String(value ?? "").replace(/[&<>"']/g, (char) => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
    }[char]));

/** A Lucide icon from the sprite; decorative unless the caller labels what it sits in. */
export const icon = (name, className = "") =>
    `<svg class="icon ${className}" aria-hidden="true" focusable="false"><use href="/static/icons/lucide.svg#${escapeHtml(name)}"></use></svg>`;
