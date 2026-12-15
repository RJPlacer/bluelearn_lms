"use strict";
(() => {
  const narrow = window.matchMedia("(max-width: 56rem)");
  document.querySelectorAll(".bl-v-sidebar").forEach((side, i) => {
    const nav = side.querySelector(".bl-v-nav");
    const button = side.querySelector(".bl-v-nav-toggle");
    if (!nav || !button) return;
    nav.id ||= "bl-visual-navigation-" + i;
    button.setAttribute("aria-controls", nav.id);
    button.hidden = false;
    const set = expanded => {
      side.classList.toggle("bl-v-nav-closed", !expanded);
      button.setAttribute("aria-expanded", String(expanded));
    };
    set(!narrow.matches);
    const onChange = () => set(!narrow.matches);
    if (narrow.addEventListener) narrow.addEventListener("change", onChange);
    else narrow.addListener(onChange);
    button.addEventListener("click", () => set(side.classList.contains("bl-v-nav-closed")));
    side.addEventListener("keydown", event => {
      if (event.key === "Escape" && narrow.matches && !side.classList.contains("bl-v-nav-closed")) {
        set(false); button.focus();
      }
    });
  });
  const legacyMenu=document.getElementById("menuDivID");
  const legacyLogo=document.querySelector(".bl-b8-portal .headerDiv .menuBtn");
  if(legacyMenu&&legacyLogo){
    const control=document.createElement("button");
    control.type="button";control.className="bl-v-legacy-menu-toggle";control.textContent="Menu";
    control.setAttribute("aria-controls",legacyMenu.id);
    const sync=()=>control.setAttribute("aria-expanded",String(!legacyMenu.classList.contains("bl-b8-hidden")));
    const reset=()=>{legacyMenu.classList.toggle("bl-b8-hidden",narrow.matches);sync();};
    legacyLogo.after(control);
    control.addEventListener("click",()=>{legacyMenu.classList.toggle("bl-b8-hidden");sync();});
    new MutationObserver(sync).observe(legacyMenu,{attributes:true,attributeFilter:["class"]});
    if(narrow.addEventListener)narrow.addEventListener("change",reset);
    reset();
  }
  document.querySelectorAll("[data-bl-show-password]").forEach(toggle => {
    const input = document.getElementById(toggle.dataset.blShowPassword);
    if (!input) return;
    toggle.addEventListener("change", () => { input.type = toggle.checked ? "text" : "password"; });
  });
  // Preserve existing public/recovery forms; add accessible labels for legacy single-field controls.
  document.querySelectorAll(".bl-v-recovery input[placeholder]:not([aria-label]):not([id])").forEach(input => {
    if (!input.closest("label")) input.setAttribute("aria-label", input.placeholder);
  });
})();
