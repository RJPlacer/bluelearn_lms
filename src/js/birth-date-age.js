"use strict";

(() => {
    const age = document.querySelector("[data-bl-age]");
    if (!age) return;

    const birthDate = age.form.elements.birth_date;
    const today = birthDate.max;

    function updateAge() {
        const date = birthDate.value;
        if (date.length !== today.length || date < birthDate.min || date > today) {
            age.value = "";
            return;
        }

        const years = Number(today.slice(0, 4)) - Number(date.slice(0, 4));
        age.value = String(years - (today.slice(5) < date.slice(5) ? 1 : 0));
    }

    birthDate.addEventListener("input", updateAge);
    birthDate.addEventListener("change", updateAge);
    window.addEventListener("pageshow", updateAge);
    updateAge();
})();
