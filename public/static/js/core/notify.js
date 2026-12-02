function toast(kind, message) {
    if (!message) return;

    let region = document.getElementById("toasts");
    if (!region) {
        region = document.createElement("div");
        region.id = "toasts";
        region.className = "toast-container position-fixed top-0 end-0 p-3";
        document.body.append(region);
    }

    const element = document.createElement("div");
    element.className = `toast align-items-center text-bg-${kind} border-0`;
    element.setAttribute("role", kind === "danger" ? "alert" : "status");
    element.innerHTML = `
        <div class="d-flex">
          <div class="toast-body"></div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto"
                  data-bs-dismiss="toast" aria-label="Fechar"></button>
        </div>`;
    element.querySelector(".toast-body").textContent = message;
    element.addEventListener("hidden.bs.toast", () => element.remove());
    region.append(element);
    bootstrap.Toast.getOrCreateInstance(element, { delay: 4000 }).show();
}

export const Notify = {
    success: (message) => toast("success", message),
    error: (message) => toast("danger", message),
};
