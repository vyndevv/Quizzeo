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
    let result = null;

    try {
        result = JSON.parse(sessionStorage.getItem(STORAGE_KEY));
    } catch (e) {
        result = null;
    }

    // Pas de résultat en mémoire : retour à la page pour rejoindre un quiz.
    if (!result || typeof result.score === "undefined") {
        window.location.replace("rejoindre.html");
        return;
    }

    const score = Number(result.score) || 0;
    const total = Number(result.total_points) || 0;
    const bonnes = Number(result.bonnes) || 0;
    const nbQuestions = Number(result.nb_questions) || 0;

    const estSondage = result.quiz_type === "sondage";

    document.getElementById("result-quiz-title").textContent = result.titre || "Quiz";

    const detail = document.getElementById("result-detail");
    const message = document.getElementById("result-message");

    if (estSondage) {
        // Questionnaire de satisfaction : pas de note, juste un remerciement.
        document.querySelector(".result-eyebrow").textContent = "Questionnaire terminé";
        document.querySelector(".result-score").style.display = "none";
        document.getElementById("result-score-label").style.display = "none";
        detail.textContent = "Vos réponses ont bien été enregistrées.";
        message.textContent = "Merci d'avoir répondu à ce questionnaire !";
        message.classList.add("is-perfect");
    } else {
        document.getElementById("result-score").textContent = String(score);
        document.getElementById("result-score-total").textContent = "/ " + total;

        const label = document.getElementById("result-score-label");
        label.textContent = total > 1 ? "points" : "point";

        detail.textContent =
            bonnes + " / " + nbQuestions + " bonne" +
            (bonnes > 1 ? "s" : "") + " réponse" +
            (bonnes > 1 ? "s" : "");

        const ratio = total > 0 ? score / total : 0;

        if (ratio === 1) {
            message.textContent = "Parfait, vous avez tout bon !";
        } else if (ratio >= 0.7) {
            message.textContent = "Très bon score, bravo !";
        } else if (ratio >= 0.4) {
            message.textContent = "Pas mal, vous y étiez presque.";
        } else {
            message.textContent = "Ce n'est pas grave, l'important c'est de participer.";
        }

        message.classList.toggle("is-perfect", ratio === 1);
    }

    // Quiz à plusieurs tentatives : proposer de rejouer.
    if (result.peut_rejouer) {
        document.getElementById("result-replay-note").textContent =
            "Vous pouvez encore rejouer ce quiz.";
        if (result.code) {
            var replay = document.getElementById("result-replay");
            replay.href = "rejoindre.html?code=" + encodeURIComponent(result.code);
            replay.hidden = false;
        }
    }

    // Le résultat ne sert qu'une fois : on le retire pour la prochaine page.
    sessionStorage.removeItem(STORAGE_KEY);
})();
