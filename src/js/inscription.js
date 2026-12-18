// Un administrateur connecté n'a accès qu'à la page admin.html.
fetch('/api/me.php', { credentials: 'same-origin' }).then(function (res) {
    return res.ok ? res.json() : null;
}).then(function (json) {
    if (json && json.user && json.user.role === 'admin') {
        window.location.replace('admin.html');
    }
}).catch(function () {});

// Afficher / masquer les mots de passe.
document.querySelectorAll(".auth-eye").forEach(function (eye) {
    var input = document.getElementById(eye.dataset.target);
    eye.addEventListener("click", function () {
        var shown = input.type === "text";
        input.type = shown ? "password" : "text";
        eye.setAttribute("aria-pressed", String(!shown));
        eye.setAttribute("aria-label", shown ? "Afficher le mot de passe" : "Masquer le mot de passe");
    });
});

import { showToast } from "./toast.js";

// Envoi du formulaire d'inscription vers l'API PHP.
var form = document.getElementById("register-form");
var feedback = document.getElementById("register-feedback");
var submitBtn = form.querySelector(".auth-submit");
var captchaQuestion = document.getElementById("captcha-question");

// Charge une nouvelle addition à chaque affichage de la page.
function loadCaptcha() {
    fetch("/api/captcha.php")
        .then(function (res) { return res.json(); })
        .then(function (json) {
            captchaQuestion.textContent = json.question;
        });
}
loadCaptcha();

// Vérifie le formulaire, bloque le bouton pendant l'envoi et recharge le captcha en cas d'erreur.
form.addEventListener("submit", function (event) {
    event.preventDefault();
    feedback.textContent = "";
    feedback.classList.remove("is-success", "is-error");

    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    submitBtn.disabled = true;

    fetch("/api/register.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            nom: form.nom.value,
            prenom: form.prenom.value,
            email: form.email.value,
            role: form.role.value,
            password: form.password.value,
            password_confirm: form.password_confirm.value,
            captcha: form.captcha.value
        })
    })
        .then(function (res) {
            return res.json().then(function (json) {
                return { ok: res.ok, json: json };
            });
        })
        .then(function (result) {
            showToast(
                result.json.message || (result.ok ? "Compte créé." : "Une erreur est survenue."),
                result.ok ? "success" : "error"
            );
            if (result.ok) {
                form.reset();
            } else {
                loadCaptcha();
            }
        })
        .catch(function () {
            showToast("Impossible de contacter le serveur.", "error");
        })
        .finally(function () {
            submitBtn.disabled = false;
        });
});
