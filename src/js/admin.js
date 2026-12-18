import { showToast } from "./toast.js";

// Page réservée à l'administrateur : sinon retour à la connexion ou au dashboard.
fetch('/api/me.php', { credentials: 'same-origin' })
    .then(function (res) {
        if (!res.ok) {
            window.location.replace('connexion.html');
            return null;
        }
        return res.json();
    })
    .then(function (json) {
        if (json && json.user && json.user.role !== 'admin') {
            window.location.replace('dashboard.html');
        }
    })
    .catch(function () {
        window.location.replace('connexion.html');
    });

// Libellés lisibles des rôles pour les tableaux.
var ROLES = {
    ecole: "École",
    entreprise: "Entreprise",
    utilisateur: "Utilisateur",
    admin: "Administrateur"
};

// Libellés lisibles des statuts de quiz.
var STATUTS = {
    brouillon: "Brouillon",
    lance: "Lancé",
    termine: "Terminé"
};

// Zone de retour de la page : le message est aussi affiché en toast.
var feedback = document.getElementById("admin-feedback");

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
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit"
    }).format(date);
}

// Crée une cellule de tableau avec un texte échappé (textContent).
function cell(text) {
    var td = document.createElement("td");
    td.textContent = text;
    return td;
}

// Envoie une action de modération puis recharge les listes.
function toggleEntity(payload, button) {
    button.disabled = true;
    fetch("/api/admin.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "same-origin",
        body: JSON.stringify(payload)
    })
        .then(function (res) {
            return res.json().then(function (json) {
                return { ok: res.ok, json: json };
            });
        })
        .then(function (result) {
            if (!result.ok || !result.json.success) {
                setFeedback(result.json.message || "Action impossible.", "error");
                button.disabled = false;
                return;
            }
            setFeedback(result.json.message || "Action effectuée.", "success");
            loadAdmin();
        })
        .catch(function () {
            setFeedback("Impossible de contacter le serveur.", "error");
            button.disabled = false;
        });
}

// Construit le tableau des utilisateurs avec un bouton Activer/Désactiver.
function renderUsers(users, currentId) {
    var body = document.getElementById("admin-users-body");
    document.getElementById("admin-users-count").textContent =
        users.length + (users.length > 1 ? " comptes" : " compte");
    body.innerHTML = "";

    if (users.length === 0) {
        var empty = document.createElement("tr");
        var td = cell("Aucun utilisateur.");
        td.colSpan = 8;
        td.className = "admin-empty";
        empty.appendChild(td);
        body.appendChild(empty);
        return;
    }

    users.forEach(function (u) {
        var tr = document.createElement("tr");

        tr.appendChild(cell(u.nom));
        tr.appendChild(cell(u.prenom));
        tr.appendChild(cell(u.email));
        tr.appendChild(cell(ROLES[u.role] || u.role));

        var etat = document.createElement("span");
        etat.className = "admin-badge " + (u.actif ? "is-active" : "is-inactive");
        etat.textContent = u.actif ? "Actif" : "Désactivé";
        var tdEtat = document.createElement("td");
        tdEtat.appendChild(etat);
        tr.appendChild(tdEtat);

        tr.appendChild(cell(formatDate(u.date_creation)));
        tr.appendChild(cell(formatDate(u.derniere_connexion)));

        var tdAction = document.createElement("td");
        if (u.role === "admin") {
            tdAction.className = "admin-muted";
            tdAction.textContent = "—";
        } else {
            var btn = document.createElement("button");
            btn.type = "button";
            btn.className = "account-quiz-action" + (u.actif ? " account-quiz-delete" : "");
            btn.textContent = u.actif ? "Désactiver" : "Activer";
            btn.addEventListener("click", function () {
                toggleEntity({ action: "toggle_user", id_utilisateur: u.id_utilisateur }, btn);
            });
            tdAction.appendChild(btn);
        }
        tr.appendChild(tdAction);

        body.appendChild(tr);
    });
}

// Construit le tableau des quiz avec un bouton Activer/Désactiver.
function renderQuizzes(quizzes) {
    var body = document.getElementById("admin-quizzes-body");
    document.getElementById("admin-quizzes-count").textContent =
        quizzes.length + (quizzes.length > 1 ? " quiz" : " quiz");
    body.innerHTML = "";

    if (quizzes.length === 0) {
        var empty = document.createElement("tr");
        var td = cell("Aucun quiz.");
        td.colSpan = 7;
        td.className = "admin-empty";
        empty.appendChild(td);
        body.appendChild(empty);
        return;
    }

    quizzes.forEach(function (q) {
        var tr = document.createElement("tr");

        tr.appendChild(cell(q.titre));
        tr.appendChild(cell(q.proprietaire_prenom + " " + q.proprietaire_nom + " (" + q.proprietaire_email + ")"));
        tr.appendChild(cell(STATUTS[q.statut] || q.statut));
        tr.appendChild(cell(String(q.nb_questions)));

        var etat = document.createElement("span");
        etat.className = "admin-badge " + (q.actif ? "is-active" : "is-inactive");
        etat.textContent = q.actif ? "Actif" : "Désactivé";
        var tdEtat = document.createElement("td");
        tdEtat.appendChild(etat);
        tr.appendChild(tdEtat);

        tr.appendChild(cell(formatDate(q.date_creation)));

        var tdAction = document.createElement("td");
        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "account-quiz-action" + (q.actif ? " account-quiz-delete" : "");
        btn.textContent = q.actif ? "Désactiver" : "Activer";
        btn.addEventListener("click", function () {
            toggleEntity({ action: "toggle_quiz", id_quiz: q.id_quiz }, btn);
        });
        tdAction.appendChild(btn);
        tr.appendChild(tdAction);

        body.appendChild(tr);
    });
}

// Charge les utilisateurs et les quiz depuis l'API d'administration.
function loadAdmin() {
    fetch("/api/admin.php", { credentials: "same-origin" })
        .then(function (res) {
            if (res.status === 401) {
                window.location.href = "connexion.html";
                return null;
            }
            if (res.status === 403) {
                window.location.href = "dashboard.html";
                return null;
            }
            if (!res.ok) throw new Error("Erreur serveur");
            return res.json();
        })
        .then(function (json) {
            if (!json || !json.success) return;
            if (json.user) {
                document.getElementById("admin-name").textContent =
                    json.user.prenom + " " + json.user.nom;
                renderUsers(json.users || [], json.user.id_utilisateur);
            } else {
                renderUsers(json.users || [], null);
            }
            renderQuizzes(json.quizzes || []);
        })
        .catch(function () {
            setFeedback("Impossible de charger les données d'administration.", "error");
        });
}

// Premier chargement de la page.
loadAdmin();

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
