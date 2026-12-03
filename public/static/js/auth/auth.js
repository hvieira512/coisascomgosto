import { API, request } from "../core/api.js";
import { icon } from "../core/html.js";
import { submitting } from "../core/modal.js";

const form = document.querySelector("#auth-form");
const submitBtn = document.querySelector("#submitBtn");
const usernameField = document.querySelector("#usernameField");
const passwordField = document.querySelector("#passwordField");
const reveal = document.querySelector("#revealPassword");

// Said under the field it is about; anything else goes under the password.
const REFUSALS = {
    401: [passwordField, "A palavra-passe não está certa. Veja se as maiúsculas estão ligadas e tente outra vez."],
    404: [usernameField, "Não encontrámos esse utilizador. Confirme como está escrito."],
    429: [passwordField, "Foram muitas tentativas seguidas. Por segurança, espere uns minutos e tente de novo."],
};

function say(field, message) {
    for (const each of [usernameField, passwordField]) {
        const feedback = document.getElementById(each.getAttribute("aria-describedby"));
        const mine = each === field;
        feedback.textContent = mine ? message : "";
        if (mine && message) each.setAttribute("aria-invalid", "true");
        else each.removeAttribute("aria-invalid");
    }
}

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

    say(null, "");
    return submitting(submitBtn, async () => {
        try {
            await request(API.auth.login, {
                method: "POST",
                body: { username, password },
                fallback: "Não conseguimos entrar agora. Veja se a internet está ligada e tente outra vez.",
            });
        } catch (error) {
            const [field, message] = REFUSALS[error.status] ?? [passwordField, error.message];
            say(field, message);
            field.focus();
            return;
        }

        // No message: the dashboard greets on arrival.
        window.location.href = "/dashboard";
    });
});
