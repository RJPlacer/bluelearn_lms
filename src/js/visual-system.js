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
    // Close a mobile menu when the user navigates or taps outside it.
    document.addEventListener("click", event => {
      if (narrow.matches && !side.contains(event.target) && !side.classList.contains("bl-v-nav-closed")) set(false);
    });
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
    document.addEventListener("click", event => {
      if (narrow.matches && !legacyMenu.contains(event.target) &&
          !control.contains(event.target) && !legacyLogo.contains(event.target)) {
        legacyMenu.classList.add("bl-b8-hidden"); sync();
      }
    });
    legacyMenu.addEventListener("keydown", event => {
      if (event.key === "Escape" && narrow.matches && !legacyMenu.classList.contains("bl-b8-hidden")) {
        legacyMenu.classList.add("bl-b8-hidden"); sync(); control.focus();
      }
    });
  }
  document.querySelectorAll("[data-bl-show-password]").forEach(toggle => {
    const input = document.getElementById(toggle.dataset.blShowPassword);
    if (!input) return;
    toggle.addEventListener("change", () => { input.type = toggle.checked ? "text" : "password"; });
  });
  // Opt in only the simple, known tables. No cell values or form controls are replaced.
  const phone = window.matchMedia("(max-width: 42rem)");
  const targets = document.querySelectorAll(".bl-c2-table table, #student_lessons_table, #student_task_table, #lesson_table");
  targets.forEach(table => {
    const header = table.tHead;
    if (!header || header.rows.length !== 1 || !table.tBodies.length) return;
    const heads = Array.from(header.rows[0].cells);
    if (!heads.length || heads.some(h => h.colSpan !== 1 || h.rowSpan !== 1)) return;
    const labels = heads.map((h,i) => {
      const text = h.textContent.trim();
      return text === "---" ? "Download" : (text || (i === 0 ? "Select" : "Detail"));
    });
    const rows = Array.from(table.tBodies).flatMap(body => Array.from(body.rows));
    if (rows.some(row => row.cells.length !== heads.length &&
        !(row.cells.length === 1 || row.cells.length < heads.length && Array.from(row.cells).some(cell=>cell.colSpan>1)))) return;
    table.classList.add("bl-mobile-rows");
    table.setAttribute("role","table");
    header.setAttribute("role","rowgroup");
    header.rows[0].setAttribute("role","row");
    heads.forEach(h=>h.setAttribute("role","columnheader"));
    Array.from(table.tBodies).forEach(body=>body.setAttribute("role","rowgroup"));
    rows.forEach(row => {
      row.setAttribute("role","row");
      let index=0;
      Array.from(row.cells).forEach(cell => {
        cell.setAttribute("role","cell");
        const label=labels[index] || "Detail";
        if (row.cells.length===heads.length && cell.colSpan===1) {
          const caption=document.createElement("span");
          caption.className="bl-mobile-cell-label";
          caption.setAttribute("aria-hidden","true");
          caption.textContent=label;
          cell.prepend(caption);
        }
        if (cell.colSpan>1 || /title|name|description|action|file|download|deadline/i.test(label)) cell.classList.add("bl-mobile-wide");
        index+=cell.colSpan;
      });
    });
    const wrap=table.closest(".bl-c2-table,.bl-b4-table");
    if (wrap) wrap.classList.add("bl-mobile-table-wrap");
  });
  // Horizontal scrolling still serves complex tables with multi-column headers.
  // Provide a keyboard-scrollable region and a hint only when it actually overflows.
  const wrappers=document.querySelectorAll(".bl-table-wrap,.bl-b4-table,.bl-b8-scroll,.bl-c2-table,.bl-feedback-table,.scroll");
  wrappers.forEach((wrap,i)=>{
    if(!wrap.querySelector("table"))return;
    const hint=document.createElement("p");
    hint.className="bl-mobile-scroll-hint";hint.id="bl-scroll-hint-"+i;
    hint.textContent="Swipe or scroll sideways to see all columns.";
    hint.hidden=true;wrap.before(hint);
    const refresh=()=>{
      const overflowing=narrow.matches&&wrap.scrollWidth>wrap.clientWidth+3&&!(phone.matches&&wrap.classList.contains("bl-mobile-table-wrap"));
      hint.hidden=!overflowing;
      if(overflowing){
        wrap.tabIndex=0;
        if(!wrap.hasAttribute("role"))wrap.setAttribute("role","region");
        if(!wrap.hasAttribute("aria-label"))wrap.setAttribute("aria-label","Scrollable data table");
        if(!wrap.hasAttribute("aria-describedby"))wrap.setAttribute("aria-describedby",hint.id);
      }else if(wrap.getAttribute("aria-describedby")===hint.id)wrap.removeAttribute("aria-describedby");
    };
    refresh();
    if("ResizeObserver" in window)new ResizeObserver(refresh).observe(wrap);
    if(narrow.addEventListener)narrow.addEventListener("change",refresh);
    if(phone.addEventListener)phone.addEventListener("change",refresh);
  });
  // Preserve existing public/recovery forms; add accessible labels for legacy single-field controls.
  document.querySelectorAll(".bl-v-recovery input[placeholder]:not([aria-label]):not([id])").forEach(input => {
    if (!input.closest("label")) input.setAttribute("aria-label", input.placeholder);
  });
})();
