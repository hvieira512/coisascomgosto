import { API, request } from "../core/api.js";
import { Notify } from "../core/notify.js";
import { icon } from "../core/html.js";
import { submitting } from "../core/modal.js";

const form = document.querySelector("#auth-form");
const submitBtn = document.querySelector("#submitBtn");
const usernameField = document.querySelector("#usernameField");
const passwordField = document.querySelector("#passwordField");
const reveal = document.querySelector("#revealPassword");

const REFUSALS = {
    401: "Palavra-passe errada.",
    404: "Não há nenhuma conta com esse nome.",
    429: "Demasiadas tentativas falhadas. Aguarde uns minutos e tente de novo.",
};

reveal.addEventListener("click", () => {
    const showing = passwordField.type === "text";
    passwordField.type = showing ? "password" : "text";
    reveal.setAttribute("aria-pressed", String(!showing));
    reveal.setAttribute("aria-label", showing ? "Mostrar palavra-passe" : "Esconder palavra-passe");
    reveal.innerHTML = icon(showing ? "eye" : "eye-off");
});

form.addEventListener("submit", (e) => {
    e.preventDefault();

    const username = usernameField.value.trim();
    // Not trimmed: the server keeps spaces in a password, so they are part of it.
    const password = passwordField.value;
    if (!username) return usernameField.focus();
    if (!password) return passwordField.focus();

    return submitting(submitBtn, async () => {
        try {
            await request(API.auth.login, {
                method: "POST",
                body: { username, password },
                fallback: "Não foi possível entrar.",
            });
        } catch (error) {
            throw new Error(REFUSALS[error.status] ?? error.message);
        }

        Notify.success("Login realizado com sucesso.");
        window.location.href = "/dashboard";
    });
});
