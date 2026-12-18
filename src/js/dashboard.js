// Accès réservé aux utilisateurs connectés.
document.documentElement.classList.add("auth-pending");

fetch("/api/me.php", { credentials: "same-origin" })
    .then(function (res) {
        if (!res.ok) {
            window.location.replace("connexion.html");
            return;
        }
        return res.json().then(function (json) {
            // Un administrateur n'a accès qu'à la page admin.html.
            if (json && json.user && json.user.role === "admin") {
                window.location.replace("admin.html");
                return;
            }
            document.documentElement.classList.remove("auth-pending");
        });
    })
    .catch(function () {
        window.location.replace("connexion.html");
    });

// Libellés lisibles des rôles.
var ROLES = {
    ecole: "École",
    entreprise: "Entreprise",
    utilisateur: "Utilisateur"
};

// Libellés des statuts et passage au statut suivant (brouillon → lancé → terminé).
var STATUTS = {
    brouillon: "Brouillon",
    lance: "Lancé",
    termine: "Terminé"
};

import { showToast } from "./toast.js";

var NEXT_STATUT = {
    brouillon: { statut: "lance", label: "Publier" },
    lance: { statut: "termine", label: "Clôturer" }
};

// Zone de retour, liste et zone de statistiques de la page.
var currentUser = null;
var feedback = document.getElementById("dash-feedback");
var listEl = document.getElementById("dash-list");
var countEl = document.getElementById("dash-count");
var statsEl = document.getElementById("dash-stats");

// Affiche un message de retour sous forme de toast.
function setFeedback(message, type) {
    feedback.textContent = "";
    feedback.classList.remove("is-success", "is-error");
    showToast(message, type);
}

// Formate une date MySQL en date et heure lisibles en français.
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

// Formate une date MySQL en date lisible sans l'heure.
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

// Formate une note /20 à la française.
function formatNote(value) {
    if (value === null || value === undefined) return "—";
    var nombre = Number(value);
    if (isNaN(nombre)) return "—";
    return nombre.toFixed(2).replace(".", ",") + " / 20";
}

// Crée un élément avec une classe et un texte échappé.
function make(tag, className, text) {
    var el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== undefined && text !== null) el.textContent = text;
    return el;
}

// Crée un badge de statut.
function makeBadge(text, className) {
    return make("span", "dash-badge " + className, text);
}

// Ajoute une carte de statistique dans la grille.
function addStat(label, value) {
    var card = make("div", "dash-stat");
    card.appendChild(make("span", "dash-stat-value", value));
    card.appendChild(make("span", "dash-stat-label", label));
    statsEl.appendChild(card);
}

// ---------- Déconnexion ----------
function logout(button) {
    button.disabled = true;
    fetch("/api/logout.php", { method: "POST", credentials: "same-origin" })
        .then(function () { window.location.href = "connexion.html"; })
        .catch(function () {
            setFeedback("Impossible de contacter le serveur.", "error");
            button.disabled = false;
        });
}

// Crée un lien ou un bouton d'action pour le haut de page.
function heroLink(text, href, primary) {
    var link = make("a", "dash-btn" + (primary ? " dash-btn-primary" : ""), text);
    link.href = href;
    return link;
}

// Crée un bouton d'action pour le haut de page.
function heroButton(text, handler) {
    var button = make("button", "dash-btn", text);
    button.type = "button";
    button.addEventListener("click", function () { handler(button); });
    return button;
}

// ---------- Rendu du tableau de bord ----------
function initDashboard(user) {
    currentUser = user;
    var role = user.role;
    var isOwner = role === "ecole" || role === "entreprise";
    var heroActions = document.getElementById("dash-hero-actions");

    document.getElementById("dash-name").textContent = user.prenom + " " + user.nom;
    document.getElementById("dash-eyebrow").textContent = isOwner
        ? "Tableau de bord " + ROLES[role].toLowerCase()
        : "Tableau de bord";
    document.getElementById("dash-subtitle").textContent = role === "ecole"
        ? "Créez vos questionnaires notés, suivez les réponses et consultez les notes de vos élèves."
        : role === "entreprise"
            ? "Créez vos questionnaires de satisfaction et analysez les réponses de vos participants."
            : "Retrouvez ici les questionnaires auxquels vous avez déjà répondu.";

    heroActions.appendChild(heroLink("Mon compte", "compte.html", false));
    if (isOwner) {
        heroActions.appendChild(heroLink("Créer un quiz", "createquizz.html", true));
    } else {
        heroActions.appendChild(heroLink("Rejoindre un quiz", "rejoindre.html", true));
    }
    heroActions.appendChild(heroButton("Se déconnecter", logout));

    // Un utilisateur répond aux questionnaires : pas de liste de quiz.
    if (role === "utilisateur") {
        document.getElementById("dash-section-title").textContent = "Mes participations";
        loadMyParticipations();
    } else {
        document.getElementById("dash-section-title").textContent = "Mes quiz";
        loadMyQuizzes();
    }
}

// ---------- Propriétaire : mes quiz ----------
// Charge la liste des quiz du propriétaire connecté.
function loadMyQuizzes() {
    listEl.innerHTML = "";
    listEl.appendChild(make("p", "account-quizzes-empty", "Chargement de vos quiz…"));

    fetch("/api/my_quizzes.php", { credentials: "same-origin" })
        .then(function (res) {
            if (!res.ok) throw new Error("Erreur serveur");
            return res.json();
        })
        .then(function (json) {
            var quizzes = (json && json.quizzes) || [];
            renderStatsOwner(quizzes);
            renderQuizList(quizzes);
        })
        .catch(function () {
            listEl.innerHTML = "";
            listEl.appendChild(make("p", "account-quizzes-empty", "Impossible de charger vos quiz."));
        });
}

// Résume les quiz du propriétaire en cartes de statistiques.
function renderStatsOwner(quizzes) {
    statsEl.innerHTML = "";
    var lances = quizzes.filter(function (q) { return q.statut === "lance"; }).length;
    var termines = quizzes.filter(function (q) { return q.statut === "termine"; }).length;
    var reponses = quizzes.reduce(function (total, q) { return total + (q.nb_reponses || 0); }, 0);
    addStat("Quiz créés", quizzes.length);
    addStat("Quiz lancés", lances);
    addStat("Quiz terminés", termines);
    addStat("Réponses reçues", reponses);
}

// Affiche chaque quiz avec ses actions : résultats, modifier, publier/clôturer, partager, supprimer.
function renderQuizList(quizzes) {
    listEl.innerHTML = "";
    countEl.textContent = quizzes.length + (quizzes.length > 1 ? " quiz" : " quiz");

    if (quizzes.length === 0) {
        listEl.appendChild(make("p", "account-quizzes-empty", "Vous n'avez pas encore créé de quiz."));
        return;
    }

    quizzes.forEach(function (quiz) {
        var item = make("article", "account-quiz dash-quiz");

        var text = make("div", "account-quiz-text");
        text.appendChild(make("h3", "account-quiz-title", quiz.titre));

        var meta = make("p", "account-quiz-meta");
        meta.textContent =
            formatShortDate(quiz.date_creation) +
            " · " + quiz.nb_questions + (quiz.nb_questions > 1 ? " questions" : " question") +
            " · " + (quiz.nb_reponses || 0) + (quiz.nb_reponses > 1 ? " réponses" : " réponse") +
            (quiz.type === "sondage" ? " · Sondage" : " · Noté") +
            (quiz.code && !quiz.sans_code ? " · Code " + quiz.code : "");
        text.appendChild(meta);

        var badges = make("div", "dash-badges");
        badges.appendChild(makeBadge(STATUTS[quiz.statut] || quiz.statut, "is-" + quiz.statut));
        if (!quiz.actif) {
            badges.appendChild(makeBadge("Désactivé", "is-disabled"));
        }
        text.appendChild(badges);

        var side = make("div", "account-quiz-side");

        // Un quiz terminé ouvre la fenêtre de résultats.
        if (quiz.statut === "termine") {
            var resultats = make("button", "account-quiz-action dash-results-btn", "Résultats");
            resultats.type = "button";
            resultats.addEventListener("click", function () { openResults(quiz); });
            side.appendChild(resultats);
        }

        // Un quiz non terminé et sans participation peut être modifié.
        if (quiz.statut !== "termine" && (quiz.nb_reponses || 0) === 0) {
            var modifier = make("a", "account-quiz-action", "Modifier");
            modifier.href = "createquizz.html?id=" + quiz.id_quiz;
            side.appendChild(modifier);
        }

        var prochain = NEXT_STATUT[quiz.statut];
        if (prochain) {
            var action = make("button", "account-quiz-action", prochain.label);
            action.type = "button";
            action.addEventListener("click", function () {
                action.disabled = true;
                changeQuizStatut(quiz.id_quiz, prochain.statut, action);
            });
            side.appendChild(action);
        }

        // Un quiz publié et actif peut être partagé.
        if (quiz.statut === "lance" && quiz.actif) {
            var partager = make("button", "account-quiz-action", "Partager");
            partager.type = "button";
            partager.addEventListener("click", function () { openShare(quiz); });
            side.appendChild(partager);
        }

        if (quiz.statut === "termine") {
            var supprimer = make("button", "account-quiz-action account-quiz-delete", "Supprimer");
            supprimer.type = "button";
            supprimer.addEventListener("click", function () {
                if (!window.confirm("Supprimer définitivement le quiz \"" + quiz.titre + "\" ?")) return;
                supprimer.disabled = true;
                deleteQuiz(quiz.id_quiz, supprimer);
            });
            side.appendChild(supprimer);
        }

        item.appendChild(text);
        item.appendChild(side);
        listEl.appendChild(item);
    });
}

// Change le statut d'un quiz (publier ou clôturer).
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

// Supprime un quiz terminé.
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

// ---------- Résultats d'un quiz (école / entreprise) ----------
var resultsModal = document.getElementById("results-modal");
var resultsTitle = document.getElementById("results-title");
var resultsSub = document.getElementById("results-sub");
var resultsBody = document.getElementById("results-body");

function closeResults() {
    resultsModal.hidden = true;
}

document.querySelectorAll("[data-results-close]").forEach(function (el) {
    el.addEventListener("click", closeResults);
});

// Ouvre la fenêtre de résultats d'un quiz.
function openResults(quiz) {
    resultsTitle.textContent = "Résultats — " + quiz.titre;
    resultsSub.textContent = "Chargement des résultats…";
    resultsBody.innerHTML = "";
    resultsModal.hidden = false;

    fetch("/api/quiz_results.php?id_quiz=" + encodeURIComponent(quiz.id_quiz), { credentials: "same-origin" })
        .then(function (res) {
            return res.json().then(function (json) {
                return { ok: res.ok, json: json };
            });
        })
        .then(function (result) {
            if (!result.ok || !result.json.success) {
                resultsSub.textContent = result.json.message || "Impossible de charger les résultats.";
                return;
            }
            renderResults(result.json);
        })
        .catch(function () {
            resultsSub.textContent = "Impossible de contacter le serveur.";
        });
}

// Affiche les résultats : classement et stats (école), participants, répartition par question et réponses libres.
function renderResults(data) {
    var quiz = data.quiz || {};
    var participations = data.participations || [];
    var questions = data.questions || [];
    var isSchool = currentUser && currentUser.role === "ecole" && quiz.type === "note";

    resultsSub.textContent =
        (isSchool ? "Notes des participants" : "Répartition des réponses") +
        " · " + participations.length + (participations.length > 1 ? " participations" : " participation");

    resultsBody.innerHTML = "";

    // Quiz noté : statistiques et classement (meilleure tentative par participant).
    if (isSchool) {
        var stats = data.statistiques || null;
        var nbCorrigees = Number(data.nb_tentatives_corrigees) || 0;

        var statsGrid = make("div", "dash-stats dash-results-stats");
        function addResultStat(label, value) {
            var card = make("div", "dash-stat");
            card.appendChild(make("span", "dash-stat-value", value));
            card.appendChild(make("span", "dash-stat-label", label));
            statsGrid.appendChild(card);
        }
        addResultStat("Moyenne", stats ? formatNote(stats.moyenne) : "—");
        addResultStat("Médiane", stats ? formatNote(stats.mediane) : "—");
        addResultStat("Meilleure note", stats ? formatNote(stats.max) : "—");
        addResultStat("Moins bonne note", stats ? formatNote(stats.min) : "—");
        addResultStat("Tentatives corrigées", nbCorrigees);
        resultsBody.appendChild(statsGrid);

        var classement = data.classement || [];
        resultsBody.appendChild(make("h3", "dash-results-heading", "Classement"));
        if (classement.length === 0) {
            resultsBody.appendChild(make("p", "dash-empty", "Aucune tentative corrigée pour ce quiz."));
        } else {
            var rankWrap = make("div", "admin-table-wrap");
            var rankTable = make("table", "admin-table");
            var rankHead = document.createElement("thead");
            var rankHeadRow = document.createElement("tr");
            ["Rang", "Participant", "Tentative", "Note"].forEach(function (label) {
                rankHeadRow.appendChild(make("th", "", label));
            });
            rankHead.appendChild(rankHeadRow);
            rankTable.appendChild(rankHead);

            var rankBody = document.createElement("tbody");
            classement.forEach(function (entry) {
                var tr = document.createElement("tr");
                tr.appendChild(make("td", "dash-note", entry.rang));
                tr.appendChild(make("td", "", entry.prenom + " " + entry.nom));
                tr.appendChild(make("td", "admin-muted", "N° " + entry.numero_tentative));
                tr.appendChild(make("td", "dash-note", formatNote(entry.note_sur_20)));
                rankBody.appendChild(tr);
            });
            rankTable.appendChild(rankBody);
            rankWrap.appendChild(rankTable);
            resultsBody.appendChild(rankWrap);
        }
    }

    // Tableau des participants.
    if (participations.length === 0) {
        resultsBody.appendChild(make("p", "dash-empty", "Aucune participation pour ce quiz."));
    } else {
        resultsBody.appendChild(make("h3", "dash-results-heading", "Participants"));
        var wrap = make("div", "admin-table-wrap");
        var table = make("table", "admin-table");
        var thead = document.createElement("thead");
        var headRow = document.createElement("tr");
        ["Participant", "Tentative"].forEach(function (label) {
            headRow.appendChild(make("th", "", label));
        });
        if (isSchool) headRow.appendChild(make("th", "", "Note"));
        headRow.appendChild(make("th", "", "Date"));
        thead.appendChild(headRow);
        table.appendChild(thead);

        var tbody = document.createElement("tbody");
        participations.forEach(function (p) {
            var tr = document.createElement("tr");
            tr.appendChild(make("td", "", p.prenom + " " + p.nom));
            tr.appendChild(make("td", "admin-muted", "N° " + p.numero_tentative));
            if (isSchool) {
                tr.appendChild(make("td", "dash-note", formatNote(p.note_sur_20)));
            }
            tr.appendChild(make("td", "admin-muted", formatDate(p.date_fin)));
            tbody.appendChild(tr);
        });
        table.appendChild(tbody);
        wrap.appendChild(table);
        resultsBody.appendChild(wrap);
    }

    // Statistiques par question : pourcentages par choix et réponses libres.
    questions.forEach(function (question, index) {
        var block = make("section", "dash-question");
        block.appendChild(make("h3", "dash-results-heading", "Question " + (index + 1) + " — " + question.enonce));
        block.appendChild(make("p", "dash-question-meta",
            question.type === "libre" ? "Réponse libre" : "QCM" +
            " · " + question.nb_reponses + (question.nb_reponses > 1 ? " réponses" : " réponse")));

        if (question.choix && question.choix.length > 0) {
            var bars = make("div", "dash-bars");
            question.choix.forEach(function (choix) {
                var row = make("div", "dash-bar-row");
                var label = make("div", "dash-bar-label");
                label.appendChild(make("span", "dash-bar-text", choix.texte));
                if (choix.est_correct) {
                    label.appendChild(makeBadge("Bonne réponse", "is-correct"));
                }
                row.appendChild(label);

                var track = make("div", "dash-bar-track");
                var fill = make("div", "dash-bar-fill");
                var pourcentage = Math.max(0, Math.min(100, Number(choix.pourcentage) || 0));
                fill.style.width = pourcentage + "%";
                track.appendChild(fill);
                row.appendChild(track);

                row.appendChild(make("span", "dash-bar-value",
                    pourcentage.toFixed(1).replace(".", ",") + " % (" + choix.nb_selections + ")"));
                bars.appendChild(row);
            });
            block.appendChild(bars);
        }

        if (question.reponses_libres && question.reponses_libres.length > 0) {
            block.appendChild(make("p", "dash-question-meta", "Réponses libres collectées"));
            var freeList = make("ul", "dash-free-list");
            question.reponses_libres.forEach(function (reponse) {
                var li = document.createElement("li");
                li.appendChild(make("p", "dash-free-text", reponse.texte));
                li.appendChild(make("span", "dash-free-author",
                    reponse.prenom + " " + reponse.nom + " · " + formatDate(reponse.date_fin)));
                freeList.appendChild(li);
            });
            block.appendChild(freeList);
        } else if (question.type === "libre") {
            block.appendChild(make("p", "dash-empty", "Aucune réponse libre pour cette question."));
        }

        resultsBody.appendChild(block);
    });
}

// ---------- Utilisateur : mes participations ----------
// Charge les participations du participant connecté.
function loadMyParticipations() {
    listEl.innerHTML = "";
    listEl.appendChild(make("p", "account-quizzes-empty", "Chargement de vos participations…"));

    fetch("/api/my_participations.php", { credentials: "same-origin" })
        .then(function (res) {
            if (!res.ok) throw new Error("Erreur serveur");
            return res.json();
        })
        .then(function (json) {
            var participations = (json && json.participations) || [];
            renderStatsUser(participations);
            renderParticipationList(participations);
        })
        .catch(function () {
            listEl.innerHTML = "";
            listEl.appendChild(make("p", "account-quizzes-empty", "Impossible de charger vos participations."));
        });
}

// Résume les participations en cartes de statistiques.
function renderStatsUser(participations) {
    statsEl.innerHTML = "";
    var quizIds = {};
    var notes = [];
    participations.forEach(function (p) {
        quizIds[p.id_quiz] = true;
        if (p.note_sur_20 !== null && p.note_sur_20 !== undefined) notes.push(Number(p.note_sur_20));
    });
    var moyenne = notes.length > 0
        ? (notes.reduce(function (a, b) { return a + b; }, 0) / notes.length).toFixed(2).replace(".", ",") + " / 20"
        : "—";
    addStat("Participations", participations.length);
    addStat("Quiz répondus", Object.keys(quizIds).length);
    addStat("Moyenne /20", moyenne);
}

// Affiche chaque participation avec la note et le lien vers ses réponses.
function renderParticipationList(participations) {
    listEl.innerHTML = "";
    countEl.textContent = participations.length + (participations.length > 1 ? " participations" : " participation");

    if (participations.length === 0) {
        var empty = make("p", "account-quizzes-empty", "Vous n'avez pas encore répondu à un quiz.");
        listEl.appendChild(empty);
        var cta = heroLink("Rejoindre un quiz", "rejoindre.html", true);
        cta.classList.add("dash-empty-cta");
        listEl.appendChild(cta);
        return;
    }

    participations.forEach(function (p) {
        var item = make("article", "account-quiz dash-quiz");
        var text = make("div", "account-quiz-text");
        text.appendChild(make("h3", "account-quiz-title", p.titre));

        var meta = make("p", "account-quiz-meta");
        meta.textContent =
            formatDate(p.date_fin) +
            " · Tentative n° " + p.numero_tentative +
            " · " + (p.type === "sondage" ? "Sondage" : "Quiz noté");
        text.appendChild(meta);

        var side = make("div", "account-quiz-side");
        if (p.type === "note" && p.note_sur_20 !== null && p.note_sur_20 !== undefined) {
            side.appendChild(makeBadge(formatNote(p.note_sur_20), "is-note"));
            side.appendChild(make("span", "account-quiz-statut",
                Number(p.score).toFixed(2).replace(".", ",") + " / " + Number(p.total_points).toFixed(2).replace(".", ",") + " pts"));
            var voir = make("a", "account-quiz-action", "Voir mes réponses");
            voir.href = "resultat.html?participation=" + p.id_participation;
            side.appendChild(voir);
        } else {
            side.appendChild(makeBadge("Répondu", "is-termine"));
        }

        item.appendChild(text);
        item.appendChild(side);
        listEl.appendChild(item);
    });
}

// ---------- Fenêtre de partage ----------
// Ouvre la fenêtre de partage : QR code, lien et code du quiz.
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
    if (event.key !== "Escape") return;
    if (!shareModal.hidden) closeShare();
    if (!resultsModal.hidden) closeResults();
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

// ---------- Démarrage ----------
// Charge le compte connecté puis affiche le tableau de bord adapté à son rôle.
fetch("/api/me.php", { credentials: "same-origin" })
    .then(function (res) {
        if (!res.ok) {
            window.location.replace("connexion.html");
            return null;
        }
        return res.json();
    })
    .then(function (json) {
        if (!json || !json.user) return;
        if (json.user.role === "admin") {
            window.location.replace("admin.html");
            return;
        }
        initDashboard(json.user);
    })
    .catch(function () {
        setFeedback("Impossible de contacter le serveur.", "error");
    });
