import { showToast } from "./toast.js";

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

// Éléments du formulaire de code et de la page.
const joinForm = document.getElementById("join-form");
const joinSubmit = document.getElementById("join-submit");
const joinFeedback = document.getElementById("join-feedback");
const joinCard = document.getElementById("join-card");
const joinHeading = document.getElementById("join-heading");
const joinQuiz = document.getElementById("join-quiz");

// Code saisi dans le composant CodeSlots (chiffres uniquement).
let currentCode = "";

window.quizCodeChange = function (code) {
    currentCode = code;
};

// Remplit le code depuis l'extérieur (lien de partage ou bouton Rejouer).
function setJoinCode(code) {
    currentCode = String(code || "").replace(/\D/g, "").slice(0, 6);
    if (window.quizCode) window.quizCode.setValue(currentCode);
    else window.__pendingJoinCode = currentCode;
}

// Affiche un message de retour sous forme de toast.
function setJoinFeedback(message, type) {
    joinFeedback.textContent = "";
    joinFeedback.classList.remove("is-success", "is-error");
    showToast(message, type);
}

const quizFeedback = document.getElementById("quiz-feedback");
const validateBtn = document.getElementById("join-validate");

let currentQuizId = null;
let currentQuizType = "note";
let currentQuestions = [];
let answers = {};
let reponsesLibres = {};
let submitting = false;

function setQuizFeedback(message, type) {
    quizFeedback.textContent = "";
    quizFeedback.classList.remove("is-success", "is-error");
    showToast(message, type);
}

// Met en surbrillance les choix sélectionnés.
function updateSelectedStyles() {
    document.querySelectorAll(".join-choice").forEach(function (btn) {
        var selection = answers[Number(btn.dataset.question)] || [];
        btn.classList.toggle("is-selected", selection.indexOf(Number(btn.dataset.choix)) !== -1);
    });
}

// Affiche les questions du quiz rejoint.
function renderQuiz(data) {
    currentQuizId = data.quiz.id_quiz;
    currentQuizType = data.quiz.type || "note";
    currentQuestions = data.questions;
    answers = {};
    reponsesLibres = {};
    submitting = false;

    document.getElementById("join-quiz-title").textContent = data.quiz.titre;

    const desc = document.getElementById("join-quiz-desc");
    desc.textContent = data.quiz.description || "";
    desc.hidden = !data.quiz.description;

    document.getElementById("join-quiz-meta").textContent =
        data.quiz.nb_questions + (data.quiz.nb_questions > 1 ? " questions" : " question");

    const container = document.getElementById("join-questions");
    container.innerHTML = "";

    data.questions.forEach(function (question, index) {
        const card = document.createElement("article");
        card.className = "join-question";

        const head = document.createElement("div");
        head.className = "join-question-head";

        const num = document.createElement("span");
        num.className = "join-question-num";
        num.textContent = String(index + 1).padStart(2, "0");

        const title = document.createElement("h3");
        title.className = "join-question-title";
        title.textContent = question.enonce;

        head.appendChild(num);
        head.appendChild(title);
        card.appendChild(head);

        // Question à réponse libre : zone de texte.
        if (question.type === "libre") {
            const zone = document.createElement("textarea");
            zone.className = "join-libre";
            zone.rows = 3;
            zone.maxLength = 1000;
            zone.placeholder = "Votre réponse…";
            zone.setAttribute("aria-label", "Réponse à la question " + (index + 1));
            zone.addEventListener("input", function () {
                if (submitting) return;
                reponsesLibres[question.id_question] = zone.value;
                setQuizFeedback("");
            });
            card.appendChild(zone);
            container.appendChild(card);
            return;
        }

        const list = document.createElement("div");
        list.className = "join-choices" + (question.type === "choix_multiple" ? " is-multiple" : "");

        if (question.type === "choix_multiple") {
            const hint = document.createElement("p");
            hint.className = "join-question-meta";
            hint.textContent = "Plusieurs réponses possibles.";
            card.appendChild(hint);
        }

        question.choix.forEach(function (choix) {
            const btn = document.createElement("button");
            btn.type = "button";
            btn.className = "join-choice";
            btn.dataset.question = String(question.id_question);
            btn.dataset.choix = String(choix.id_choix);
            btn.textContent = choix.texte;

            btn.addEventListener("click", function () {
                if (submitting || btn.disabled) return;
                var current = answers[question.id_question] || [];
                if (question.type === "choix_multiple") {
                    var position = current.indexOf(choix.id_choix);
                    if (position === -1) current.push(choix.id_choix);
                    else current.splice(position, 1);
                    answers[question.id_question] = current;
                } else {
                    answers[question.id_question] = [choix.id_choix];
                }
                updateSelectedStyles();
                setQuizFeedback("");
            });

            list.appendChild(btn);
        });

        card.appendChild(list);
        container.appendChild(card);
    });

    setQuizFeedback("");
    validateBtn.hidden = false;
    validateBtn.disabled = false;

    joinHeading.hidden = true;
    joinCard.hidden = true;
    joinQuiz.hidden = false;
    window.scrollTo({ top: 0, behavior: "smooth" });
}

// Colorie les réponses après correction et bloque les choix.
function applyCorrection(correction) {
    const parQuestion = {};
    correction.forEach(function (item) {
        parQuestion[item.id_question] = item;
    });

    document.querySelectorAll(".join-choice").forEach(function (btn) {
        btn.disabled = true;
        const idQuestion = Number(btn.dataset.question);
        const idChoix = Number(btn.dataset.choix);
        const item = parQuestion[idQuestion];
        if (!item) return;

        if (idChoix === item.id_choix_correct) {
            btn.classList.add("is-correct");
        } else if (idChoix === item.id_choix_selectionne && !item.est_correct) {
            btn.classList.add("is-wrong");
        }
    });
}

// Validation des réponses : vérifie que tout est rempli puis envoie à l'API.
validateBtn.addEventListener("click", function () {
    if (submitting || !currentQuizId) return;

    const manquantes = currentQuestions.filter(function (q) {
        if (q.type === "libre") {
            return !(reponsesLibres[q.id_question] || "").trim();
        }
        var selection = answers[q.id_question] || [];
        return !selection.length;
    });

    if (manquantes.length > 0) {
        setQuizFeedback("Répondez à toutes les questions avant de valider.", "error");
        return;
    }

    submitting = true;
    validateBtn.disabled = true;
    setQuizFeedback("");

    fetch("/api/submit_quiz.php", {
        method: "POST",
        credentials: "same-origin",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            id_quiz: currentQuizId,
            answers: answers,
            reponses_libres: reponsesLibres
        })
    })
        .then(function (response) {
            if (response.status === 401) {
                window.location.replace("connexion.html");
                return null;
            }
            return response.json()
                .catch(function () {
                    return { success: false, message: "Erreur serveur, veuillez réessayer." };
                })
                .then(function (body) {
                    return { ok: response.ok, body: body };
                });
        })
        .then(function (result) {
            if (!result) return;
            submitting = false;

            if (!result.ok || !result.body.success) {
                validateBtn.disabled = false;
                setQuizFeedback(result.body.message || "Impossible de valider vos réponses.", "error");
                return;
            }

            const body = result.body;
            const bonnes = body.correction.filter(function (c) { return c.est_correct; }).length;

            // Transfère le résultat à la page dédiée et y redirige.
            try {
                sessionStorage.setItem("quizzeo_result", JSON.stringify({
                    id_participation: body.id_participation,
                    titre: document.getElementById("join-quiz-title").textContent,
                    quiz_type: body.quiz_type || currentQuizType,
                    score: body.score,
                    note_sur_20: body.note_sur_20,
                    total_points: body.total_points,
                    bonnes: bonnes,
                    nb_questions: body.correction.length,
                    peut_rejouer: !!body.peut_rejouer,
                    code: currentCode.trim()
                }));
            } catch (e) {
                // Stockage indisponible : on affiche quand même la correction.
            }

            window.location.href = "/resultat.html";
        })
        .catch(function () {
            submitting = false;
            validateBtn.disabled = false;
            setQuizFeedback("Impossible de contacter le serveur.", "error");
        });
});


// Envoi du code à 6 chiffres pour rejoindre le quiz.
joinForm.addEventListener("submit", function (event) {
    event.preventDefault();
    setJoinFeedback("");

    const code = currentCode.trim();

    if (!/^\d{6}$/.test(code)) {
        setJoinFeedback("Entrez un code à 6 chiffres.", "error");
        return;
    }

    joinSubmit.disabled = true;

    fetch("/api/join_quiz.php?code=" + encodeURIComponent(code), {
        credentials: "same-origin"
    })
        .then(function (response) {
            if (response.status === 401) {
                window.location.replace("connexion.html");
                return null;
            }
            return response.json()
                .catch(function () {
                    return { success: false, message: "Erreur serveur, veuillez réessayer." };
                })
                .then(function (body) {
                    return { ok: response.ok, body: body };
                });
        })
        .then(function (result) {
            if (!result) return;
            if (!result.ok || !result.body.success) {
                setJoinFeedback(result.body.message || "Impossible de rejoindre le quiz.", "error");
                if (window.quizCode) window.quizCode.setStatus("error");
                return;
            }
            renderQuiz(result.body);
        })
        .catch(function () {
            setJoinFeedback("Impossible de contacter le serveur.", "error");
        })
        .finally(function () {
            joinSubmit.disabled = false;
        });
});

// Lien de partage : /quiz/5 ou /quizz/id-5 (ou ?id=5).
// Le code du quiz est récupéré puis le formulaire est envoyé tout seul.
var idPartage = new URLSearchParams(window.location.search).get("id");
if (!idPartage) {
    var matchLien = window.location.pathname.match(/\/qui(?:z|zz)\/(?:id-)?(\d+)\/?$/);
    if (matchLien) idPartage = matchLien[1];
}

var codePartage = new URLSearchParams(window.location.search).get("code");

if (idPartage) {
    fetch("/api/quiz_by_id.php?id=" + encodeURIComponent(idPartage), {
        credentials: "same-origin"
    })
        .then(function (response) {
            return response.json()
                .catch(function () {
                    return { success: false, message: "Impossible de charger le quiz." };
                })
                .then(function (body) {
                    return { ok: response.ok, body: body };
                });
        })
        .then(function (result) {
            if (!result.ok || !result.body.success) {
                setJoinFeedback(result.body.message || "Ce quiz n'est plus disponible.", "error");
                return;
            }
            setJoinCode(result.body.quiz.code);
            joinForm.requestSubmit();
        })
        .catch(function () {
            setJoinFeedback("Impossible de contacter le serveur.", "error");
        });
} else if (codePartage && /^\d{6}$/.test(codePartage)) {
    // Retour vers un quiz avec son code (bouton Rejouer).
    setJoinCode(codePartage);
    joinForm.requestSubmit();
}
