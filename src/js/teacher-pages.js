"use strict";
(() => {
    const search = document.querySelector("[data-bl-directory-search]");
    if (search) {
        const rows = Array.from(document.querySelectorAll("[data-bl-directory-row]"));
        const count = document.getElementById("student-count");
        search.addEventListener("input", () => {
            const query = search.value.trim().toLocaleLowerCase();
            let visible = 0;
            rows.forEach(row => {
                row.hidden = !row.textContent.toLocaleLowerCase().includes(query);
                if (!row.hidden) visible++;
            });
            count.textContent = visible + (visible === 1 ? " enrollment" : " enrollments");
        });
    }
    const form = document.getElementById("teacher-password-form");
    if (form) {
        const password = form.elements.new_password;
        const confirm = form.elements.confirm_new_password;
        const validate = () => confirm.setCustomValidity(confirm.value && confirm.value !== password.value ? "Passwords do not match." : "");
        password.addEventListener("input", validate);
        confirm.addEventListener("input", validate);
        form.querySelector("[data-bl-password-visibility]").addEventListener("change", event => {
            form.querySelectorAll("input[autocomplete$='password']").forEach(input => input.type = event.target.checked ? "text" : "password");
        });
    }
})();

(() => {
    const add = document.getElementById("add_task");
    const update = document.getElementById("update_task");
    if (!add || !update) return;
    const title = document.getElementById("task-editor-title");
    const cancel = document.getElementById("cancel-task-edit");
    const setMode = editing => {
        add.hidden = editing; update.hidden = !editing; cancel.hidden = !editing;
        title.textContent = editing ? "Update task" : "Add task";
    };
    cancel.addEventListener("click", () => setMode(false));
    document.getElementById("new-task-link").addEventListener("click", () => setMode(false));
    document.querySelectorAll(".update-btn").forEach(button => {
        button.addEventListener("click", () => {
            update.elements.task_id.value = button.dataset.id;
            update.elements.task_name.value = button.dataset.name;
            update.elements.task_deadline.value = (button.dataset.deadline || "").replace(" ", "T");
            update.elements.task_description.value = button.dataset.description;
            update.elements.overall_score.value = button.dataset.overall;
            update.elements.task_file.value = "";
            setMode(true);
            document.getElementById("task-editor").scrollIntoView({block:"start"});
            update.elements.task_name.focus({preventScroll:true});
        });
    });
    document.getElementById("add_criteria").addEventListener("click", () => {
        const row = document.createElement("div");
        row.className = "bl-teacher-criteria";
        row.innerHTML = '<div class="bl-field"><label>Criterion name<input name="criteria_name[]" required placeholder="Criterion name"></label></div><div class="bl-field"><label>Weight (%)<input name="weight_percentage[]" type="number" min="1" max="100" required></label></div>';
        document.getElementById("grading_criteria_container").append(row);
        row.querySelector("input").focus();
    });
})();
