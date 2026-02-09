console.log("Ticketing JS chargé");

// ---------- Helpers (affichage/masquage) ----------
function show(el) { el.classList.remove("is-hidden"); }
function hide(el) { el.classList.add("is-hidden"); }

// ---------- Toast succès ----------
function toastSuccess(message) {
    const toast = document.querySelector("#toastSuccess");
    if (!toast) return;

    const text = toast.querySelector(".toast-text");
    if (text) text.textContent = message;

    show(toast);
    window.clearTimeout(toast._timer);
    toast._timer = window.setTimeout(() => hide(toast), 3500);
}

// ---------- Validation : ticket-create ----------
function validateTicketForm() {
    let errors = 0;

    const title = document.querySelector("#title");
    const project = document.querySelector("#project");
    const type = document.querySelector("#type");
    const status = document.querySelector("#statusCreate");
    const description = document.querySelector("#description");
    const estimate = document.querySelector("#estimate");
    const assignees = document.querySelectorAll('input[name="assignees"]');

    const titleErr = document.querySelector("#title_error");
    const projectErr = document.querySelector("#project_error");
    const typeErr = document.querySelector("#type_error");
    const statusErr = document.querySelector("#status_error");
    const descErr = document.querySelector("#description_error");
    const estErr = document.querySelector("#estimate_error");
    const asgErr = document.querySelector("#assignees_error");

    // Titre
    if (title && titleErr) {
        if (title.value.trim() === "") { show(titleErr); errors++; }
        else hide(titleErr);
    }

    // Projet
    if (project && projectErr) {
        if (!project.value || project.value.trim() === "") { show(projectErr); errors++; }
        else hide(projectErr);
    }

    // Type
    if (type && typeErr) {
        if (!type.value) { show(typeErr); errors++; }
        else hide(typeErr);
    }

    // Statut
    if (status && statusErr) {
        if (!status.value) { show(statusErr); errors++; }
        else hide(statusErr);
    }

    // Description (min 10 caractères)
    if (description && descErr) {
        if (description.value.trim().length < 10) { show(descErr); errors++; }
        else hide(descErr);
    }

    // Assignés : au moins un checkbox
    if (asgErr && assignees.length) {
        const checked = Array.from(assignees).some(cb => cb.checked);
        if (!checked) { show(asgErr); errors++; }
        else hide(asgErr);
    }

    // Estimation : optionnelle, mais si remplie => >= 0
    if (estimate && estErr) {
        const raw = estimate.value.trim();
        if (raw === "") {
            hide(estErr);
        } else {
            const val = Number(raw);
            if (Number.isNaN(val) || val < 0) { show(estErr); errors++; }
            else hide(estErr);
        }
    }

    return errors;
}

function initTicketCreate() {
    const form = document.querySelector("#ticketForm");
    if (!form) return;

    // Bonus UX : cacher l’erreur dès qu’on corrige le champ
    const title = document.querySelector("#title");
    const titleErr = document.querySelector("#title_error");
    if (title && titleErr) {
        title.addEventListener("input", () => {
            if (title.value.trim() !== "") hide(titleErr);
        });
    }

    form.addEventListener("submit", (event) => {
        event.preventDefault();

        const nbErrors = validateTicketForm();
        if (nbErrors === 0) {
            form.reset();
            toastSuccess("Ticket créé avec succès.");
        }
    });
}
document.addEventListener("DOMContentLoaded", () => {
    initTicketCreate();
});
