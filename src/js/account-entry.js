"use strict";

const registration = document.querySelector("[data-bl-registration]");
if (registration) {
    const password = registration.elements.password;
    const confirmation = registration.elements.c_password;
    const mismatch = document.getElementById("password-match-error");
    const visibility = document.getElementById("show");
    visibility.closest("label").hidden = false;

    function validatePasswords() {
        const tooLong = new TextEncoder().encode(password.value).length > 72;
        password.setCustomValidity(tooLong ? "Use a password of no more than 72 bytes." : "");
        const doesNotMatch = confirmation.value !== "" && confirmation.value !== password.value;
        confirmation.setCustomValidity(doesNotMatch ? mismatch.textContent : "");
        mismatch.hidden = !doesNotMatch;
        if (doesNotMatch) confirmation.setAttribute("aria-invalid", "true");
        else confirmation.removeAttribute("aria-invalid");
    }

    password.addEventListener("input", validatePasswords);
    confirmation.addEventListener("input", validatePasswords);
    registration.addEventListener("submit", event => {
        validatePasswords();
        if (!registration.reportValidity()) event.preventDefault();
    });
    visibility.addEventListener("change", () => {
        password.type = confirmation.type = visibility.checked ? "text" : "password";
    });
}

const verification = document.querySelector("[data-bl-verify-email]");
if (verification) {
    verification.addEventListener("submit", event => {
        if (event.submitter?.value !== "resend") return;
        if (!verification.elements.username.reportValidity() || !verification.elements.email.reportValidity()) {
            event.preventDefault();
        }
    });
}
