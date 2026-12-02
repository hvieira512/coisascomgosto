/** A link makes the toast stay until closed: it is something to do, not just news. */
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

    const element = document.createElement("div");
    element.className = `toast align-items-center text-bg-${kind} border-0`;
    element.dataset.message = message;
    element.setAttribute("role", kind === "danger" ? "alert" : "status");
    element.innerHTML = `
        <div class="d-flex">
          <div class="toast-body"></div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto"
                  data-bs-dismiss="toast" aria-label="Fechar"></button>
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
    bootstrap.Toast.getOrCreateInstance(element, { delay: 4000, autohide: !link }).show();
}

export const Notify = {
    success: (message) => toast("success", message),
    error: (message, link) => toast("danger", message, link),
};
