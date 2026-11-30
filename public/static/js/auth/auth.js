import { API, request } from "../core/api.js";
import { Notify } from "../core/notify.js";
import { escapeHtml } from "../core/html.js";
import { submitting } from "../core/modal.js";

const submitBtn = document.querySelector("#submitBtn");
const usernameField = document.querySelector("#usernameField");
const formHeader = document.querySelector("#form-header");
const form = document.querySelector("#auth-form");

const REFUSALS = {
    401: "Palavra-passe errada.",
    404: "Não há nenhuma conta com esse nome.",
    429: "Demasiadas tentativas falhadas. Aguarde uns minutos e tente de novo.",
};

form.addEventListener("submit", (e) => {
    e.preventDefault();

    const mode = submitBtn.dataset.mode || "check";

    const username = usernameField.value.trim();
    if (!username) return;

    const password = mode === "login" ? document.querySelector("#passwordField").value.trim() : "";
    if (mode === "login" && !password) return;

    return submitting(submitBtn, async () => {
        try {
            await request(API.auth.login, {
                method: "POST",
                body: mode === "check" ? { username } : { username, password },
                fallback: "Não foi possível entrar.",
            });
        } catch (error) {
            // Asked with the name alone, a 401 means the account exists.
            if (error.status === 401 && mode === "check") {
                submitBtn.dataset.mode = "login";
                renderLoginForm(username);
                return;
            }
            throw new Error(REFUSALS[error.status] ?? error.message);
        }

        Notify.success("Login realizado com sucesso.");
        window.location.href = "/dashboard";
    });
});

function renderLoginForm(username) {
    formHeader.innerHTML = `
        <p class="eyebrow">Área reservada</p>
        <h1 class="h2 font-display mb-2">Olá, ${escapeHtml(username)}!</h1>
        <p class="text-body-secondary mb-0">Introduza a sua palavra-passe para entrar.</p>
    `;
    appendPasswordField();
    submitBtn.querySelector("span").textContent = "Entrar";
    document.querySelector("#passwordField").focus();
}

function appendPasswordField() {
    if (document.querySelector("#passwordField")) return;

    const field = document.createElement("div");
    field.className = "mb-3";
    field.innerHTML = `
        <label class="form-label" for="passwordField">Palavra-passe</label>
        <input type="password" class="form-control form-control-lg" name="password"
               id="passwordField" autocomplete="current-password" required>
    `;

    const anchor = submitBtn.parentElement;
    anchor.parentNode.insertBefore(field, anchor);
}
