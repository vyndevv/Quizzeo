import { showToast } from "./toast.js";

// Un administrateur connecté n'a accès qu'à la page admin.html.
fetch('/api/me.php', { credentials: 'same-origin' }).then(function (res) {
    return res.ok ? res.json() : null;
}).then(function (json) {
    if (json && json.user && json.user.role === 'admin') {
        window.location.replace('admin.html');
    }
}).catch(function () {});

// Afficher / masquer le mot de passe.
var password = document.getElementById("password");
var eye = document.querySelector(".auth-eye");
eye.addEventListener("click", function () {
    var shown = password.type === "text";
    password.type = shown ? "password" : "text";
    eye.setAttribute("aria-pressed", String(!shown));
    eye.setAttribute("aria-label", shown ? "Afficher le mot de passe" : "Masquer le mot de passe");
});

// Envoi du formulaire de connexion vers l'API PHP.
var form = document.getElementById("login-form");
var feedback = document.getElementById("login-feedback");
var submitBtn = form.querySelector(".auth-submit");

// Envoi des identifiants à l'API puis redirection selon le rôle.
form.addEventListener("submit", function (event) {
    event.preventDefault();
    feedback.textContent = "";
    feedback.classList.remove("is-success", "is-error");

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    // Bloque le bouton pendant l'envoi.
    submitBtn.disabled = true;

    fetch("/api/login.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "same-origin",
        body: JSON.stringify({
            email: form.email.value,
            password: form.password.value
        })
    })
        .then(function (res) {
            return res.json().then(function (json) {
                return { ok: res.ok, json: json };
            });
        })
        .then(function (result) {
            showToast(
                result.json.message || (result.ok ? "Connexion réussie." : "Une erreur est survenue."),
                result.ok ? "success" : "error"
            );
            if (result.ok) {
                form.reset();
                var role = result.json && result.json.user ? result.json.user.role : "";
                window.location.href = role === "admin" ? "admin.html" : "dashboard.html";
            }
        })
        .catch(function () {
            showToast("Impossible de contacter le serveur.", "error");
        })
        .finally(function () {
            submitBtn.disabled = false;
        });
});
