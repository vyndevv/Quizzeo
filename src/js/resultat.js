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

(function () {
    const STORAGE_KEY = "quizzeo_result";
    // Résultat laissé en session par la page « Rejoindre un quiz ».
    let sessionResult = null;

    try {
        sessionResult = JSON.parse(sessionStorage.getItem(STORAGE_KEY));
    } catch (e) {
        sessionResult = null;
    }

    const params = new URLSearchParams(window.location.search);
    // Identifiant de participation : priorité au paramètre d'URL, sinon session.
    let idParticipation = Number(params.get("participation") || 0);
    if (!idParticipation && sessionResult && sessionResult.id_participation) {
        idParticipation = Number(sessionResult.id_participation) || 0;
    }

    // Pas de participation à afficher : retour à la page pour rejoindre un quiz.
    if (!idParticipation && (!sessionResult || typeof sessionResult.score === "undefined")) {
        window.location.replace("rejoindre.html");
        return;
    }

    // Formate une note /20 ou des points avec deux décimales à la française.
    function formatNote(value) {
        if (value === null || value === undefined) return "—";
        const nombre = Number(value);
        if (isNaN(nombre)) return "—";
        return nombre.toFixed(2).replace(".", ",");
    }

    // Formate des points sans zéro inutile (ex. 2,5).
    function formatPoints(value) {
        if (value === null || value === undefined) return "—";
        const nombre = Number(value);
        if (isNaN(nombre)) return "—";
        return nombre.toFixed(2).replace(/\.?0+$/, "").replace(".", ",");
    }

    // Crée un élément avec une classe et un texte échappé.
    function make(tag, className, text) {
        const el = document.createElement(tag);
        if (className) el.className = className;
        if (text !== undefined && text !== null) el.textContent = text;
        return el;
    }

    // Affiche une correction (questions, réponses du participant, bonnes réponses).
    function renderCorrection(data) {
        const section = document.getElementById("result-correction-section");
        const container = document.getElementById("result-correction");
        if (!section || !container) return;

        container.innerHTML = "";
        const questions = data.questions || [];

        questions.forEach(function (question, index) {
            const block = make("article", "result-question");

            const head = make("div", "result-question-head");
            head.appendChild(make("span", "result-question-num", String(index + 1).padStart(2, "0")));
            head.appendChild(make("h3", "result-question-title", question.enonce));
            block.appendChild(head);

            const meta = make("p", "result-question-meta");
            const pointsObtenus = question.points_obtenus;
            meta.textContent =
                formatPoints(pointsObtenus) + " / " + formatPoints(question.points) + " pt" +
                (Number(question.points) > 1 ? "s" : "") +
                (Number(question.penalite) > 0 ? " · pénalité " + formatPoints(question.penalite) : "");
            block.appendChild(meta);

            const status = make("span", "result-badge " + (question.est_correct ? "is-correct" : (Number(pointsObtenus) > 0 ? "is-partial" : "is-wrong")),
                question.est_correct ? "Bonne réponse" : (Number(pointsObtenus) > 0 ? "Partiellement correcte" : "Incorrecte"));
            block.appendChild(status);

            if (question.type === "libre") {
                const reponse = make("p", "result-libre",
                    question.reponse_libre ? question.reponse_libre : "Aucune réponse.");
                block.appendChild(reponse);
            } else {
                const list = make("div", "result-choices");
                (question.choix || []).forEach(function (choix) {
                    const row = make("div", "result-choice");
                    if (choix.est_correct) row.classList.add("is-correct");
                    if (choix.selectionne && !choix.est_correct) row.classList.add("is-wrong");

                    const text = make("span", "result-choice-text", choix.texte);
                    row.appendChild(text);

                    const tags = make("span", "result-choice-tags");
                    if (choix.selectionne) tags.appendChild(make("span", "result-badge is-selected", "Votre réponse"));
                    if (choix.est_correct) tags.appendChild(make("span", "result-badge is-correct", "Bonne réponse"));
                    row.appendChild(tags);

                    list.appendChild(row);
                });
                block.appendChild(list);
            }

            container.appendChild(block);
        });

        if (questions.length > 0) {
            section.hidden = false;
        }
    }

    // Affiche le résumé (note ou remerciement).
    function renderSummary(data) {
        const score = Number(data.score) || 0;
        const total = Number(data.total_points) || 0;
        const noteSur20 = data.note_sur_20;
        const estSondage = data.type === "sondage";
        const bonnes = Number(data.bonnes) || 0;
        const nbQuestions = Number(data.nb_questions) || (data.questions ? data.questions.length : 0);

        document.getElementById("result-quiz-title").textContent = data.titre || "Quiz";

        const detail = document.getElementById("result-detail");
        const message = document.getElementById("result-message");
        const scoreValue = document.getElementById("result-score");
        const scoreTotal = document.getElementById("result-score-total");
        const scoreLabel = document.getElementById("result-score-label");

        if (estSondage) {
            // Questionnaire de satisfaction : pas de note, juste un remerciement.
            document.querySelector(".result-eyebrow").textContent = "Questionnaire terminé";
            scoreValue.parentElement.style.display = "none";
            scoreLabel.style.display = "none";
            detail.textContent = "Vos réponses ont bien été enregistrées.";
            message.textContent = "Merci d'avoir répondu à ce questionnaire !";
            message.classList.add("is-perfect");
            return;
        }

        // Quiz noté : note finale sur 20 et points obtenus.
        const note = noteSur20 !== null && noteSur20 !== undefined ? Number(noteSur20) : null;
        scoreValue.textContent = note !== null ? formatNote(note) : formatPoints(score);
        scoreTotal.textContent = "/ " + (note !== null ? "20" : formatPoints(total));
        scoreLabel.textContent = note !== null ? "note finale" : "points";

        detail.textContent =
            formatPoints(score) + " / " + formatPoints(total) + " points obtenus" +
            (nbQuestions > 0
                ? " · " + bonnes + " / " + nbQuestions + " bonne" + (bonnes > 1 ? "s" : "") + " réponse" + (bonnes > 1 ? "s" : "")
                : "");

        const ratio = note !== null ? note / 20 : (total > 0 ? score / total : 0);

        if (ratio >= 1) {
            message.textContent = "Parfait, vous avez tout bon !";
        } else if (ratio >= 0.7) {
            message.textContent = "Très bon score, bravo !";
        } else if (ratio >= 0.4) {
            message.textContent = "Pas mal, vous y étiez presque.";
        } else {
            message.textContent = "Ce n'est pas grave, l'important c'est de participer.";
        }

        message.classList.toggle("is-perfect", ratio >= 1);
    }

    // Affiche le bouton « Rejouer » si le quiz accepte encore une tentative.
    function renderReplay(data) {
        const peutRejouer = data.peut_rejouer;
        const code = data.code;
        if (!peutRejouer) return;
        document.getElementById("result-replay-note").textContent =
            "Vous pouvez encore rejouer ce quiz.";
        if (code) {
            const replay = document.getElementById("result-replay");
            replay.href = "rejoindre.html?code=" + encodeURIComponent(code);
            replay.hidden = false;
        }
    }

    // Charge le résultat et la correction depuis l'API de participation.
    if (idParticipation) {
        fetch("/api/participation_result.php?id_participation=" + encodeURIComponent(idParticipation), {
            credentials: "same-origin"
        })
            .then(function (response) {
                return response.json()
                    .catch(function () {
                        return { success: false };
                    })
                    .then(function (body) {
                        return { ok: response.ok, body: body };
                    });
            })
            .then(function (result) {
                if (!result.ok || !result.body.success) {
                    // Repli sur les données de session si l'API échoue.
                    if (sessionResult && typeof sessionResult.score !== "undefined") {
                        renderSummary({
                            titre: sessionResult.titre,
                            type: sessionResult.quiz_type,
                            score: sessionResult.score,
                            total_points: sessionResult.total_points,
                            note_sur_20: sessionResult.note_sur_20,
                            bonnes: sessionResult.bonnes,
                            nb_questions: sessionResult.nb_questions
                        });
                        renderReplay(sessionResult);
                    } else {
                        document.getElementById("result-detail").textContent =
                            "Impossible de charger le résultat.";
                    }
                    return;
                }

                const body = result.body;
                const questions = body.questions || [];
                const bonnes = questions.filter(function (q) { return q.est_correct; }).length;

                const data = {
                    titre: body.quiz ? body.quiz.titre : (sessionResult ? sessionResult.titre : ""),
                    type: body.quiz ? body.quiz.type : "note",
                    score: body.score,
                    total_points: body.total_points,
                    note_sur_20: body.note_sur_20,
                    bonnes: bonnes,
                    nb_questions: questions.length,
                    questions: questions
                };

                renderSummary(data);
                if (data.type === "note") {
                    renderCorrection(body);
                }
                if (sessionResult) {
                    renderReplay(sessionResult);
                }
            })
            .catch(function () {
                document.getElementById("result-detail").textContent =
                    "Impossible de contacter le serveur.";
            });
    } else {
        // Ancien résultat en session sans identifiant de participation.
        renderSummary({
            titre: sessionResult.titre,
            type: sessionResult.quiz_type,
            score: sessionResult.score,
            total_points: sessionResult.total_points,
            note_sur_20: sessionResult.note_sur_20,
            bonnes: sessionResult.bonnes,
            nb_questions: sessionResult.nb_questions
        });
        renderReplay(sessionResult);
    }

    // Le résultat de session ne sert qu'une fois.
    sessionStorage.removeItem(STORAGE_KEY);
})();
