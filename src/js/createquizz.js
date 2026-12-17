import { showToast } from "./toast.js";

// Accès réservé aux utilisateurs connectés.
document.documentElement.classList.add("auth-pending");
window.QUIZ_USER_ROLE = null;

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
            // Un utilisateur répond aux questionnaires et ne crée pas de quiz.
            if (json && json.user && json.user.role === "utilisateur") {
                window.location.replace("dashboard.html");
                return;
            }
            // École : questionnaire noté. Entreprise : questionnaire de satisfaction.
            window.QUIZ_USER_ROLE = json.user.role;
            if (window.startCreateForm) window.startCreateForm(json.user.role);
            document.documentElement.classList.remove("auth-pending");
        });
    })
    .catch(function () {
        window.location.replace("connexion.html");
    });

// Prépare le formulaire selon le rôle : école (QCM noté) ou entreprise (satisfaction).
window.startCreateForm = function (role) {
    if (window.createFormStarted) return;
    window.createFormStarted = true;

    const isEcole = role === "ecole";
    const questionsContainer = document.getElementById("questions-container");
    const addQuestionBtn = document.getElementById("add-question");
    const quizForm = document.getElementById("quiz-form");
    const submitBtn = quizForm.querySelector(".submit-btn");
    const editId = Number(new URLSearchParams(window.location.search).get("id") || 0);
    const isEdit = editId > 0;

    // Textes adaptés au rôle et au mode (création ou modification).
    const intro = document.querySelector(".create-intro");
    const questionsSub = document.getElementById("questions-sub");
    if (isEdit) {
        document.title = "Modifier un quiz — Quizzeo";
        document.querySelector(".create-heading h1").innerHTML = 'Modifiez votre <span>quiz.</span>';
        submitBtn.innerHTML = 'Enregistrer les modifications <span>→</span>';
        const cancelBtn = quizForm.querySelector(".cancel-btn");
        if (cancelBtn) cancelBtn.href = "dashboard.html";
    }
    if (isEcole) {
        intro.textContent = (isEdit ? "Modifiez" : "Créez") + " un questionnaire noté : des questions QCM avec des points et une bonne réponse.";
        questionsSub.textContent = "Ajoutez les questions QCM, leurs points et la bonne réponse.";
    } else {
        intro.textContent = (isEdit ? "Modifiez" : "Créez") + " un questionnaire de satisfaction : des questions QCM ou à réponse libre.";
        questionsSub.textContent = "Ajoutez des questions QCM ou des questions à réponse libre.";
    }

    let questionCount = 0;

    // Création d'une nouvelle question (ou chargement d'une question existante).
    function addQuestion(question) {
        questionCount++;

        const questionCard = document.createElement("article");
        questionCard.className = "question-card";
        questionCard.dataset.question = questionCount;

        // École : champ points. Entreprise : choix du type de question.
        const optionsHtml = isEcole
            ? `
                <div class="question-options is-single">
                    <div class="form-group question-points">
                        <label for="points-${questionCount}">Points *</label>
                        <input
                            type="number"
                            id="points-${questionCount}"
                            class="question-points-input"
                            min="0.5"
                            max="100"
                            step="0.5"
                            value="1"
                            required
                        >
                    </div>
                </div>
            `
            : `
                <div class="question-options">
                    <div class="form-group">
                        <label for="type-${questionCount}">Type de question</label>
                        <select id="type-${questionCount}" class="question-type-select">
                            <option value="choix_unique">QCM (choix unique)</option>
                            <option value="libre">Réponse libre</option>
                        </select>
                    </div>
                </div>
            `;

        const answersHint = isEcole
            ? "<small>Sélectionnez la bonne réponse.</small>"
            : "<small>Les participants choisissent une seule réponse.</small>";

        questionCard.innerHTML = `
            <div class="question-top">
                <h3>Question ${questionCount}</h3>

                <button
                    type="button"
                    class="delete-question"
                    aria-label="Supprimer cette question"
                    title="Supprimer la question"
                >
                    ✕
                </button>
            </div>

            <div class="form-group">
                <label>Intitulé de la question *</label>

                <input
                    type="text"
                    class="question-title"
                    placeholder="Écrivez votre question..."
                    maxlength="500"
                    required
                >
            </div>

            ${optionsHtml}

            <div class="answers-heading">
                <span>Propositions de réponses</span>
                ${answersHint}
            </div>

            <div class="answers-container"></div>

            <button type="button" class="add-answer-btn">
                + Ajouter une réponse
            </button>

            <p class="libre-note" hidden>
                Les participants répondront par un texte libre.
            </p>
        `;

        // Pour une entreprise, un QCM n'a pas de bonne réponse.
        if (!isEcole) questionCard.classList.add("is-entreprise");

        questionsContainer.appendChild(questionCard);

        const answersContainer = questionCard.querySelector(".answers-container");
        const typeSelect = questionCard.querySelector(".question-type-select");

        if (question) {
            // Question existante : préremplir les champs.
            questionCard.querySelector(".question-title").value = question.enonce || "";

            if (isEcole) {
                const pointsInput = questionCard.querySelector(".question-points-input");
                if (pointsInput) pointsInput.value = question.points;
            } else if (typeSelect) {
                typeSelect.value = question.type === "libre" ? "libre" : "choix_unique";
                typeSelect.dispatchEvent(new Event("change"));
            }

            (question.propositions || []).forEach(function (proposition) {
                addAnswer(answersContainer, proposition);
            });
        } else {
            // Ajout de deux réponses par défaut.
            addAnswer(answersContainer);
            addAnswer(answersContainer);
        }

        // Ajouter une proposition.
        questionCard.querySelector(".add-answer-btn")
            .addEventListener("click", function () {
                if (answersContainer.children.length >= 6) {
                    alert("Maximum 6 propositions par question.");
                    return;
                }

                addAnswer(answersContainer);
            });

        // Supprimer la question.
        questionCard.querySelector(".delete-question")
            .addEventListener("click", function () {
                questionCard.remove();
                updateQuestionNumbers();
            });

        // Entreprise : bascule entre QCM et réponse libre.
        if (typeSelect) {
            typeSelect.addEventListener("change", function () {
                const isLibre = typeSelect.value === "libre";
                questionCard.classList.toggle("is-libre", isLibre);

                questionCard.querySelector(".libre-note").hidden = !isLibre;

                questionCard.querySelectorAll(".answer-input, .correct-radio").forEach(function (el) {
                    el.disabled = isLibre;
                    if (el.classList.contains("answer-input")) {
                        el.required = !isLibre;
                    }
                });
            });
        }
    }

    // Création d'une proposition de réponse.
    function addAnswer(container, data) {
        const answerCount = container.children.length + 1;
        const checked = data
            ? (data.correcte ? "checked" : "")
            : (answerCount === 1 ? "checked" : "");

        const answer = document.createElement("div");
        answer.className = "answer-item";

        answer.innerHTML = `
            <label class="correct-answer">
                <input
                    type="radio"
                    class="correct-radio"
                    name="correct-${questionCount}"
                    ${checked}
                    aria-label="Définir cette proposition comme bonne réponse"
                >
                <span></span>
            </label>

            <input
                type="text"
                class="answer-input"
                placeholder="Proposition ${answerCount}"
                maxlength="250"
                required
            >

            <button
                type="button"
                class="delete-answer"
                aria-label="Supprimer cette réponse"
                title="Supprimer la réponse"
            >✕</button>
        `;

        container.appendChild(answer);

        if (data && typeof data.texte === "string") {
            answer.querySelector(".answer-input").value = data.texte;
        }

        answer.querySelector(".delete-answer")
            .addEventListener("click", function () {
                if (container.children.length <= 2) {
                    alert("Une question doit avoir au moins deux réponses.");
                    return;
                }

                const wasCorrect = answer.querySelector(".correct-radio").checked;
                answer.remove();

                if (wasCorrect) {
                    container.querySelector(".correct-radio").checked = true;
                }

                updateAnswerNumbers(container);
            });

        updateAnswerNumbers(container);
    }

    // Actualiser les numéros des questions.
    function updateQuestionNumbers() {
        const cards = questionsContainer.querySelectorAll(".question-card");

        cards.forEach(function (card, index) {
            card.querySelector(".question-top h3").textContent =
                "Question " + (index + 1);
        });
    }

    // Actualiser les placeholders des réponses.
    function updateAnswerNumbers(container) {
        container.querySelectorAll(".answer-input").forEach(function (input, index) {
            input.placeholder = "Proposition " + (index + 1);
        });
    }

    // Bouton ajouter une question.
    addQuestionBtn.addEventListener("click", function () {
        addQuestion();
    });

    // Gestion des tentatives multiples.
    const multipleAttempts = document.getElementById("multiple-attempts");
    const attemptsContainer = document.getElementById("attempts-container");
    const attemptsLimit = document.getElementById("attempts-limit");
    const dateDebut = document.getElementById("date-debut");
    const dateFin = document.getElementById("date-fin");

    // Convertit une valeur datetime-local (heure locale) en date SQL UTC.
    function localInputToUtcSql(value) {
        if (!value) return "";
        const d = new Date(value);
        if (isNaN(d.getTime())) return "";
        const p = function (n) { return String(n).padStart(2, "0"); };
        return d.getUTCFullYear() + "-" + p(d.getUTCMonth() + 1) + "-" + p(d.getUTCDate()) +
            " " + p(d.getUTCHours()) + ":" + p(d.getUTCMinutes()) + ":" + p(d.getUTCSeconds());
    }

    // Convertit une date SQL UTC en valeur datetime-local (heure locale).
    function utcSqlToLocalInput(value) {
        if (!value) return "";
        const d = new Date(String(value).replace(" ", "T") + "Z");
        if (isNaN(d.getTime())) return "";
        const p = function (n) { return String(n).padStart(2, "0"); };
        return d.getFullYear() + "-" + p(d.getMonth() + 1) + "-" + p(d.getDate()) +
            "T" + p(d.getHours()) + ":" + p(d.getMinutes());
    }

    multipleAttempts.addEventListener("change", function () {
        attemptsContainer.hidden = !this.checked;
        attemptsLimit.required = this.checked;
    });

    // Modification : charge le quiz et ses questions existantes.
    if (isEdit) {
        submitBtn.disabled = true;
        fetch("/api/quiz_edit.php?id_quiz=" + encodeURIComponent(editId), { credentials: "same-origin" })
            .then(function (response) {
                return response.json()
                    .catch(function () {
                        return { success: false, message: "Erreur serveur, veuillez réessayer." };
                    })
                    .then(function (body) {
                        return { ok: response.ok, body: body };
                    });
            })
            .then(function (result) {
                if (!result.ok || !result.body.success) {
                    showToast(result.body.message || "Impossible de charger le quiz.", "error");
                    return;
                }

                if (!result.body.editable) {
                    showToast(result.body.message || "Ce quiz ne peut plus être modifié.", "error");
                    return;
                }

                const quiz = result.body.quiz;
                document.getElementById("quiz-title").value = quiz.titre || "";
                document.getElementById("quiz-description").value = quiz.description || "";

                if (quiz.tentatives_max > 1) {
                    multipleAttempts.checked = true;
                    attemptsContainer.hidden = false;
                    attemptsLimit.value = quiz.tentatives_max;
                }

                document.getElementById("no-code").checked = !!quiz.sans_code;
                dateDebut.value = utcSqlToLocalInput(quiz.date_ouverture);
                dateFin.value = utcSqlToLocalInput(quiz.date_fermeture);

                (quiz.questions || []).forEach(function (q) {
                    addQuestion(q);
                });
                if ((quiz.questions || []).length === 0) addQuestion();

                submitBtn.disabled = false;
            })
            .catch(function () {
                showToast("Impossible de contacter le serveur.", "error");
            });
    } else {
        // Première question automatique en création.
        addQuestion();
    }

    // Soumission du formulaire.
    quizForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const cards = questionsContainer.querySelectorAll(".question-card");

        if (cards.length === 0) {
            showToast("Ajoutez au moins une question.", "error");
            return;
        }

        const quizData = {
            titre: document.getElementById("quiz-title").value.trim(),
            description: document.getElementById("quiz-description").value.trim(),
            tentatives_multiples: multipleAttempts.checked,
            limite_tentatives: multipleAttempts.checked
                ? Number(attemptsLimit.value)
                : 1,
            sans_code: document.getElementById("no-code").checked,
            date_debut: localInputToUtcSql(dateDebut.value),
            date_fin: localInputToUtcSql(dateFin.value),
            questions: []
        };

        if (isEdit) quizData.id_quiz = editId;

        let valid = true;

        cards.forEach(function (card, index) {
            const title = card.querySelector(".question-title").value.trim();
            if (!title) valid = false;

            if (isEcole) {
                // École : question QCM notée avec points et une bonne réponse.
                const points = Number(card.querySelector(".question-points-input").value);
                if (!(points > 0)) valid = false;

                const answerData = [];
                let bonnesReponses = 0;

                card.querySelectorAll(".answer-item").forEach(function (answer) {
                    const value = answer.querySelector(".answer-input").value.trim();
                    const correct = answer.querySelector(".correct-radio").checked;

                    if (!value) valid = false;
                    if (correct) bonnesReponses++;

                    answerData.push({
                        texte: value,
                        correcte: correct
                    });
                });

                if (answerData.length < 2 || bonnesReponses !== 1) valid = false;

                quizData.questions.push({
                    numero: index + 1,
                    intitule: title,
                    points: points,
                    propositions: answerData
                });
                return;
            }

            // Entreprise : QCM sans bonne réponse ou réponse libre.
            const typeSelect = card.querySelector(".question-type-select");
            const type = typeSelect ? typeSelect.value : "choix_unique";

            if (type === "libre") {
                quizData.questions.push({
                    numero: index + 1,
                    intitule: title,
                    type: "libre"
                });
                return;
            }

            const propositions = [];

            card.querySelectorAll(".answer-item").forEach(function (answer) {
                const value = answer.querySelector(".answer-input").value.trim();
                if (!value) valid = false;
                propositions.push({ texte: value });
            });

            if (propositions.length < 2) valid = false;

            quizData.questions.push({
                numero: index + 1,
                intitule: title,
                type: "choix_unique",
                propositions: propositions
            });
        });

        if (!valid) {
            showToast(
                isEcole
                    ? "Vérifiez que chaque question a un intitulé, des points et une seule bonne réponse, et que chaque réponse est remplie."
                    : "Vérifiez que chaque question a un intitulé et que toutes les réponses QCM sont remplies.",
                "error"
            );
            return;
        }

        if (dateDebut.value && dateFin.value && new Date(dateFin.value) <= new Date(dateDebut.value)) {
            showToast("La date de fin doit être après la date de début.", "error");
            return;
        }

        if (!quizForm.reportValidity()) return;

        submitBtn.disabled = true;

        fetch(isEdit ? "/api/update_quiz.php" : "/api/create_quiz.php", {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(quizData)
        })
            .then(function (response) {
                return response.json()
                    .catch(function () {
                        return { success: false, message: "Erreur serveur, veuillez réessayer." };
                    })
                    .then(function (body) {
                        return { ok: response.ok, body: body };
                    });
            })
            .then(function (result) {
                if (!result.ok || !result.body.success) {
                    showToast(
                        result.body.message || (isEdit ? "Erreur lors de la modification du quiz." : "Erreur lors de la création du quiz."),
                        "error"
                    );
                    return;
                }

                showToast(
                    result.body.message || (isEdit ? "Quiz modifié avec succès !" : "Quiz créé avec succès !"),
                    "success"
                );

                if (isEdit) {
                    setTimeout(function () {
                        window.location.href = "dashboard.html";
                    }, 800);
                }
            })
            .catch(function () {
                showToast("Impossible de contacter le serveur.", "error");
            })
            .finally(function () {
                submitBtn.disabled = false;
            });
    });
};

// Le rôle peut déjà être connu si la requête de session s'est terminée avant ce script.
if (window.QUIZ_USER_ROLE) {
    window.startCreateForm(window.QUIZ_USER_ROLE);
}
