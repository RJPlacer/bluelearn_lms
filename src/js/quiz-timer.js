"use strict";

const quizForm = document.querySelector("form[data-quiz-seconds]");
if (quizForm) {
    const expiresAt = Date.now() + Number(quizForm.dataset.quizSeconds) * 1000;
    const timer = quizForm.querySelector("[data-quiz-countdown]");
    const expired = quizForm.querySelector("[data-quiz-expired]");
    const submit = quizForm.querySelector('button[value="submit"]');
    const update = () => {
        const remaining = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
        const minutes = Math.floor(remaining / 60);
        timer.textContent = "Time remaining: " + minutes + ":" + String(remaining % 60).padStart(2, "0");
        if (!remaining) {
            submit.disabled = true;
            expired.hidden = false;
        }
        return remaining;
    };
    const interval = window.setInterval(() => {
        if (!update()) window.clearInterval(interval);
    }, 1000);
    document.addEventListener("visibilitychange", update);
    quizForm.addEventListener("submit", event => {
        if (!update()) event.preventDefault();
    });
    update();
}
