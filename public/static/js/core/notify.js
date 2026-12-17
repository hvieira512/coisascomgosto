import { icon } from "./html.js";

/**
 * News in the brand's navy, gone after four seconds (Bootstrap holds it while
 * the pointer or focus is on it). An error stays until closed: it says what
 * to do, and that needs reading.
 */
function toast(kind, message, link) {
    if (!message) return;

    let region = document.getElementById("toasts");
    if (!region) {
        region = document.createElement("div");
        region.id = "toasts";
        region.className = "toast-container position-fixed top-0 end-0 p-3";
        document.body.append(region);
    }
    if ([...region.children].some((shown) => shown.dataset.message === message)) return;

    const failed = kind === "danger";
    const element = document.createElement("div");
    element.className = `toast toast-ccg ${failed ? "is-error" : "is-success"}`;
    element.dataset.message = message;
    element.setAttribute("role", failed ? "alert" : "status");
    element.innerHTML = `
        <div class="d-flex align-items-start">
          <span class="disc toast-disc" aria-hidden="true">${icon(failed ? "circle-alert" : "check", "icon-sm")}</span>
          <div class="toast-body"></div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Fechar"></button>
        </div>`;
    const body = element.querySelector(".toast-body");
    body.textContent = message;
    if (link) {
        const anchor = document.createElement("a");
        anchor.className = "d-block mt-1 fw-bold text-reset";
        anchor.href = link.href;
        anchor.target = "_blank";
        anchor.textContent = link.label;
        body.append(anchor);
    }
    element.addEventListener("hidden.bs.toast", () => element.remove());
    region.append(element);
    bootstrap.Toast.getOrCreateInstance(element, { delay: 4000, autohide: !failed }).show();
}

export const Notify = {
    success: (message) => toast("success", message),
    error: (message, link) => toast("danger", message, link),
};
