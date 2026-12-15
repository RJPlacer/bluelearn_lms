"use strict";
(() => {
    const edit = document.getElementById("edit_profile_btn");
    const form = document.getElementById("personal_info_form");
    const fields = form.querySelectorAll("#personal_info_table input, #personal_info_table select");
    const save = document.getElementById("saveBtn");
    const status = document.getElementById("profile_edit_status");
    edit.addEventListener("click", () => {
        const editing = save.disabled;
        if (!editing) form.reset();
        fields.forEach(field => { field.disabled = !editing; });
        save.disabled = !editing;
        edit.setAttribute("aria-expanded", String(editing));
        edit.textContent = editing ? "Cancel editing" : "Edit profile";
        status.textContent = editing ? "Editing profile" : "Viewing profile";
    });
    const chooser = document.getElementById("custom-file-input");
    const avatar = document.getElementById("profile_holder");
    const zoomed = document.getElementById("profile_zoomed");
    const original = avatar.src;
    const dialog = document.getElementById("photo_dialog");
    let previewUrl = null;
    chooser.addEventListener("change", () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        const photo = chooser.files[0];
        chooser.setCustomValidity(photo && (photo.size > 2 * 1024 * 1024 || !["image/jpeg", "image/png", "image/gif"].includes(photo.type)) ? "Choose a JPG, PNG or GIF image up to 2 MB." : "");
        if (photo && chooser.validity.valid) previewUrl = URL.createObjectURL(photo);
        avatar.src = zoomed.src = previewUrl || original;
    });
    document.getElementById("photo_zoom").addEventListener("click", () => dialog.showModal());
})();
