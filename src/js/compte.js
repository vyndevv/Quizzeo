import { showToast } from "./toast.js";

// Libellés lisibles des rôles.
var ROLES = {
    ecole: "École",
    entreprise: "Entreprise",
    utilisateur: "Utilisateur"
};

// Zone de retour de la page et utilisateur connecté.
var feedback = document.getElementById("account-feedback");
var currentUser = null;

// Affiche un message de retour sous forme de toast.
function setFeedback(message, type) {
    feedback.textContent = "";
    feedback.classList.remove("is-success", "is-error");
    showToast(message, type);
}

// Formate une date MySQL en date lisible en français.
function formatDate(value) {
    if (!value) return "—";
    var date = new Date(value.replace(" ", "T"));
    if (isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat("fr-FR", {
        day: "numeric",
        month: "long",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit"
    }).format(date);
}

// Remplit une valeur du compte et garde le texte complet au survol.
function setRowText(id, value) {
    const el = document.getElementById(id);
    el.textContent = value;
    el.title = value;
}

// Affiche les infos du compte dans la page et dans les formulaires.
function renderUser(user) {
    currentUser = user;
    document.getElementById("account-name").textContent = user.prenom + " " + user.nom;
    setRowText("account-lastname", user.nom);
    setRowText("account-firstname", user.prenom);
    setRowText("account-email", user.email);
    const roleEl = document.getElementById("account-role");
    roleEl.textContent = ROLES[user.role] || user.role;
    roleEl.dataset.role = user.role;
    roleEl.title = ROLES[user.role] || user.role;
    setRowText("account-created", formatDate(user.date_creation));
    setRowText("account-last-login", formatDate(user.derniere_connexion));
    document.getElementById("account-avatar").textContent =
        (user.prenom.charAt(0) + user.nom.charAt(0)).toUpperCase();

    document.getElementById("profile-lastname").value = user.nom;
    document.getElementById("profile-firstname").value = user.prenom;
    document.getElementById("profile-email").value = user.email;
}

// Récupère le compte connecté depuis la session PHP.
fetch("/api/me.php", { credentials: "same-origin" })
    .then(function (res) {
        if (!res.ok) {
            window.location.href = "connexion.html";
            return null;
        }
        return res.json();
    })
    .then(function (json) {
        if (!json || !json.user) return;
        // Un administrateur n'a accès qu'à la page admin.html.
        if (json.user.role === "admin") {
            window.location.replace("admin.html");
            return;
        }
        renderUser(json.user);
        // Un utilisateur répond aux quiz : il n'a pas de section « Mes quiz ».
        if (json.user.role === "utilisateur") {
            var quizzesCard = document.querySelector(".account-quizzes-card");
            if (quizzesCard) quizzesCard.style.display = "none";
            return;
        }
        loadMyQuizzes();
    })
    .catch(function () {
        setFeedback("Impossible de contacter le serveur.", "error");
    });

// Libellés des statuts et passage au statut suivant (brouillon → lancé → terminé).
var STATUTS = {
    brouillon: "Brouillon",
    lance: "Lancé",
    termine: "Terminé"
};

var NEXT_STATUT = {
    brouillon: { statut: "lance", label: "Publier" },
    lance: { statut: "termine", label: "Clôturer" }
};

// Change le statut d'un quiz puis recharge la liste.
function changeQuizStatut(idQuiz, statut, button) {
    fetch("/api/update_quiz_status.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "same-origin",
        body: JSON.stringify({ id_quiz: idQuiz, statut: statut })
    })
        .then(function (res) {
            return res.json().then(function (json) {
                return { ok: res.ok, json: json };
            });
        })
        .then(function (result) {
            if (!result.ok || !result.json.success) {
                setFeedback(result.json.message || "Impossible de modifier le statut.", "error");
                if (button) button.disabled = false;
                return;
            }
            setFeedback(result.json.message || "Statut du quiz mis à jour.", "success");
            loadMyQuizzes();
        })
        .catch(function () {
            setFeedback("Impossible de contacter le serveur.", "error");
            if (button) button.disabled = false;
        });
}

// Supprime un quiz terminé puis recharge la liste.
function deleteQuiz(idQuiz, button) {
    fetch("/api/delete_quiz.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "same-origin",
        body: JSON.stringify({ id_quiz: idQuiz })
    })
        .then(function (res) {
            return res.json().then(function (json) {
                return { ok: res.ok, json: json };
            });
        })
        .then(function (result) {
            if (!result.ok || !result.json.success) {
                setFeedback(result.json.message || "Impossible de supprimer le quiz.", "error");
                if (button) button.disabled = false;
                return;
            }
            setFeedback(result.json.message || "Quiz supprimé.", "success");
            loadMyQuizzes();
        })
        .catch(function () {
            setFeedback("Impossible de contacter le serveur.", "error");
            if (button) button.disabled = false;
        });
}

// Formate une date MySQL sans l'heure.
function formatShortDate(value) {
    if (!value) return "—";
    var date = new Date(value.replace(" ", "T"));
    if (isNaN(date.getTime())) return value;
    return new Intl.DateTimeFormat("fr-FR", {
        day: "numeric",
        month: "long",
        year: "numeric"
    }).format(date);
}

// Charge et affiche les quiz créés par l'utilisateur connecté.
function loadMyQuizzes() {
    var list = document.getElementById("account-quizzes-list");
    var count = document.getElementById("account-quizzes-count");

    fetch("/api/my_quizzes.php", { credentials: "same-origin" })
        .then(function (res) {
            if (!res.ok) throw new Error("Erreur serveur");
            return res.json();
        })
        .then(function (json) {
            var quizzes = (json && json.quizzes) || [];
            list.innerHTML = "";
            count.textContent = quizzes.length + " quiz";

            if (quizzes.length === 0) {
                var empty = document.createElement("p");
                empty.className = "account-quizzes-empty";
                empty.textContent = "Vous n'avez pas encore créé de quiz.";
                list.appendChild(empty);
                return;
            }

            quizzes.forEach(function (quiz) {
                var item = document.createElement("article");
                item.className = "account-quiz";

                var text = document.createElement("div");
                text.className = "account-quiz-text";

                var title = document.createElement("h3");
                title.className = "account-quiz-title";
                title.textContent = quiz.titre;
                text.appendChild(title);

                var meta = document.createElement("p");
                meta.className = "account-quiz-meta";
                meta.textContent =
                    formatShortDate(quiz.date_creation) +
                    " · " + quiz.nb_questions + (quiz.nb_questions > 1 ? " questions" : " question") +
                    (quiz.code && !quiz.sans_code ? " · Code " + quiz.code : "");
                text.appendChild(meta);

                var side = document.createElement("div");
                side.className = "account-quiz-side";

                var statut = document.createElement("span");
                statut.className = "account-quiz-statut";
                statut.textContent = STATUTS[quiz.statut] || quiz.statut;
                side.appendChild(statut);

                // Un quiz désactivé par l'administrateur reste visible avec la mention.
                if (!quiz.actif) {
                    var desactive = document.createElement("span");
                    desactive.className = "admin-badge is-inactive";
                    desactive.textContent = "Désactivé";
                    side.appendChild(desactive);
                }

                // Un quiz non terminé et sans participation peut être modifié.
                if (quiz.statut !== "termine" && (quiz.nb_reponses || 0) === 0) {
                    var modifier = document.createElement("a");
                    modifier.className = "account-quiz-action";
                    modifier.href = "createquizz.html?id=" + quiz.id_quiz;
                    modifier.textContent = "Modifier";
                    side.appendChild(modifier);
                }

                // Bouton pour passer au statut suivant : brouillon → lancé → terminé.
                var prochain = NEXT_STATUT[quiz.statut];
                if (prochain) {
                    var action = document.createElement("button");
                    action.type = "button";
                    action.className = "account-quiz-action";
                    action.textContent = prochain.label;
                    action.addEventListener("click", function () {
                        action.disabled = true;
                        changeQuizStatut(quiz.id_quiz, prochain.statut, action);
                    });
                    side.appendChild(action);
                }

                // Bouton pour partager un quiz publié.
                if (quiz.statut === "lance") {
                    var partager = document.createElement("button");
                    partager.type = "button";
                    partager.className = "account-quiz-action";
                    partager.textContent = "Partager";
                    partager.addEventListener("click", function () {
                        openShare(quiz);
                    });
                    side.appendChild(partager);
                }

                // Bouton pour supprimer un quiz terminé.
                if (quiz.statut === "termine") {
                    var supprimer = document.createElement("button");
                    supprimer.type = "button";
                    supprimer.className = "account-quiz-action account-quiz-delete";
                    supprimer.textContent = "Supprimer";
                    supprimer.addEventListener("click", function () {
                        if (!window.confirm("Supprimer définitivement le quiz \"" + quiz.titre + "\" ?")) return;
                        supprimer.disabled = true;
                        deleteQuiz(quiz.id_quiz, supprimer);
                    });
                    side.appendChild(supprimer);
                }

                item.appendChild(text);
                item.appendChild(side);
                list.appendChild(item);
            });
        })
        .catch(function () {
            list.innerHTML = "";
            var error = document.createElement("p");
            error.className = "account-quizzes-empty";
            error.textContent = "Impossible de charger vos quiz.";
            list.appendChild(error);
        });
}

// Fenêtre de partage : QR code, lien et code du quiz.
var shareModal = document.getElementById("share-modal");
var shareQr = document.getElementById("share-qr");
var shareLink = document.getElementById("share-link");
var shareCode = document.getElementById("share-code");
var shareCopy = document.getElementById("share-copy");

function openShare(quiz) {
    var url = window.location.origin + "/quiz/" + quiz.id_quiz;
    document.getElementById("share-title").textContent = "Partager le quiz";
    document.getElementById("share-quiz-name").textContent = quiz.titre;
    shareQr.src = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" + encodeURIComponent(url);
    shareLink.value = url;
    // Un quiz sans code ne montre pas de code dans le partage.
    var showCode = !quiz.sans_code && !!quiz.code;
    document.getElementById("share-code-label").hidden = !showCode;
    shareCode.hidden = !showCode;
    shareCode.textContent = showCode ? quiz.code : "";
    shareCopy.textContent = "Copier";
    shareModal.hidden = false;
}

function closeShare() {
    shareModal.hidden = true;
}

document.querySelectorAll("[data-share-close]").forEach(function (el) {
    el.addEventListener("click", closeShare);
});

document.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && !shareModal.hidden) closeShare();
});

// Copie le lien de partage dans le presse-papiers.
shareCopy.addEventListener("click", function () {
    function copied() {
        shareCopy.textContent = "Copié !";
        showToast("Lien copié.", "success");
        setTimeout(function () { shareCopy.textContent = "Copier"; }, 1500);
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(shareLink.value).then(copied);
    } else {
        shareLink.select();
        document.execCommand("copy");
        copied();
    }
});

// Ferme tous les panneaux de formulaire.
var panelButtons = document.querySelectorAll(".account-action");

function closePanels() {
    panelButtons.forEach(function (button) {
        button.setAttribute("aria-expanded", "false");
        button.classList.remove("is-active");
        document.getElementById(button.dataset.panel).hidden = true;
    });
}

// Ouvre un panneau de formulaire et ferme l'autre.
panelButtons.forEach(function (button) {
    button.addEventListener("click", function () {
        var panel = document.getElementById(button.dataset.panel);
        var isOpen = !panel.hidden;

        closePanels();

        if (!isOpen) {
            panel.hidden = false;
            button.setAttribute("aria-expanded", "true");
            button.classList.add("is-active");
            var firstInput = panel.querySelector("input");
            if (firstInput) firstInput.focus();
        }
        setFeedback("");
    });
});

// Boutons Annuler et croix : ferme le panneau et vide le formulaire mot de passe.
document.querySelectorAll(".account-form [data-close]").forEach(function (button) {
    button.addEventListener("click", function () {
        var form = button.closest("form");
        form.reset();
        if (form.id === "identity-form" && currentUser) renderUser(currentUser);
        closePanels();
        setFeedback("");
    });
});

// Envoie un formulaire de profil à l'API.
function submitProfileForm(form, payload, successMessage) {
    var button = form.querySelector("button[type=submit]");
    button.disabled = true;
    setFeedback("");

    fetch("/api/profile.php", {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
    })
        .then(function (res) {
            return res.json().then(function (json) {
                return { ok: res.ok, json: json };
            });
        })
        .then(function (result) {
            if (!result.ok || !result.json.success) {
                setFeedback(result.json.message || "Une erreur est survenue.", "error");
                button.disabled = false;
                return;
            }

            setFeedback(result.json.message || successMessage, "success");
            button.disabled = false;

            form.reset();
            if (form.id === "identity-form" && currentUser) renderUser(currentUser);
            closePanels();
        })
        .catch(function () {
            setFeedback("Impossible de contacter le serveur.", "error");
            button.disabled = false;
        });
}

// Envoi du formulaire des informations du compte.
var identityForm = document.getElementById("identity-form");
identityForm.addEventListener("submit", function (event) {
    event.preventDefault();
    submitProfileForm(
        identityForm,
        {
            action: "info",
            nom: identityForm.nom.value.trim(),
            prenom: identityForm.prenom.value.trim(),
            email: identityForm.email.value.trim()
        },
        "Informations mises à jour."
    );
});

// Envoi du formulaire de changement de mot de passe.
var passwordForm = document.getElementById("password-form");
passwordForm.addEventListener("submit", function (event) {
    event.preventDefault();
    submitProfileForm(
        passwordForm,
        {
            action: "password",
            current_password: passwordForm.current_password.value,
            new_password: passwordForm.new_password.value,
            confirm_password: passwordForm.confirm_password.value
        },
        "Mot de passe modifié."
    );
});

// Déconnexion : détruit la session puis revient à la connexion.
var logoutBtn = document.getElementById("logout-btn");
logoutBtn.addEventListener("click", function () {
    logoutBtn.disabled = true;
    fetch("/api/logout.php", { method: "POST", credentials: "same-origin" })
        .then(function () {
            window.location.href = "connexion.html";
        })
        .catch(function () {
            setFeedback("Impossible de contacter le serveur.", "error");
            logoutBtn.disabled = false;
        });
});
