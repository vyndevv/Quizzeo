// Toast simple : un message temporaire en haut à droite de l'écran.
const DURATION = 4000;

export function showToast(message, type) {
    if (!message) return;

    var container = document.getElementById("toast-container");
    if (!container) {
        container = document.createElement("div");
        container.id = "toast-container";
        container.className = "toast-container";
        container.setAttribute("role", "status");
        container.setAttribute("aria-live", "polite");
        document.body.appendChild(container);
    }

    var toast = document.createElement("div");
    toast.className = "toast toast--" + (type === "success" || type === "error" ? type : "info");
    toast.textContent = message;
    container.appendChild(toast);

    requestAnimationFrame(function () {
        toast.classList.add("is-visible");
    });

    setTimeout(function () {
        toast.classList.remove("is-visible");
        setTimeout(function () {
            toast.remove();
        }, 300);
    }, DURATION);
}
