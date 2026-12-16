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
  document.querySelectorAll("[data-bl-nav-role]").forEach(nav => {
    const role = nav.dataset.blNavRole;
    nav.querySelectorAll("[data-bl-nav-section]").forEach(group => {
      const key = "bluelearn.nav." + role + "." + group.dataset.blNavSection;
      try {
        if (!group.querySelector("[aria-current]") && localStorage.getItem(key) === "closed") group.open = false;
      } catch {
        // Native disclosure still works when storage is unavailable.
      }
      group.querySelector("summary").addEventListener("click", event => {
        if (event.defaultPrevented) return;
        try { localStorage.setItem(key, group.open ? "closed" : "open"); } catch {}
      });
    });
    if (role === "admin" && location.pathname.endsWith("/admin_dashboard.php")) {
      const overview = nav.querySelector('a[href="admin_dashboard.php"]');
      const sections = Array.from(nav.querySelectorAll('a[href^="admin_dashboard.php#"]'));
      const updateLocation = () => {
        const active = sections.find(link => link.hash === location.hash);
        sections.forEach(link => link.removeAttribute("aria-current"));
        if (active) {
          overview?.removeAttribute("aria-current");
          active.setAttribute("aria-current", "location");
          active.closest("details").open = true;
        } else overview?.setAttribute("aria-current", "page");
      };
      updateLocation();
      window.addEventListener("hashchange", updateLocation);
    }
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
  const targets = document.querySelectorAll(".bl-c2-table table, .bl-admin-accounts table, .bl-management-table table, #student_lessons_table, #student_task_table, #lesson_table");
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
    const wrap=table.closest(".bl-c2-table,.bl-b4-table,.bl-admin-accounts,.bl-management-table");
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

(() => {
  function poll(interval, callback) {
    let pending = false;
    let queued = null;
    const run = async (options = {}) => {
      if (document.hidden) return;
      if (pending) {
        if (options.force || options.type === "visibilitychange") queued = options;
        return;
      }
      pending = true;
      const controller = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 15000);
      try { await callback(controller.signal, options); } catch {
        // Keep the currently displayed information until the next successful request.
      } finally {
        clearTimeout(timeout);
        pending = false;
        if (queued) {
          const next = queued;
          queued = null;
          void run(next);
        }
      }
    };
    setInterval(run, interval);
    document.addEventListener("visibilitychange", run);
    return run;
  }

  const badges = Array.from(document.querySelectorAll("[data-bl-count]"));
  let updateCounts = () => {};
  if (badges.length) {
    updateCounts = poll(30000, async signal => {
      const response = await fetch("portal_counts.php", {
        signal, credentials: "same-origin", cache: "no-store", redirect: "error",
        headers: {"Accept": "application/json"}
      });
      if (!response.ok) return;
      const counts = await response.json();
      const descriptions = {messages: "unread", notifications: "unread", reviews: "pending", students: "total", announcements: "total", accounts: "total"};
      badges.forEach(badge => {
        const key = badge.dataset.blCount;
        const label = badge.dataset.blCountLabel;
        const count = counts[key];
        if (!Number.isSafeInteger(count)) return;
        const hasCount = count > 0;
        badge.hidden = !hasCount;
        badge.textContent = hasCount ? (count > 99 ? "99+" : String(count)) : "";
        const link = badge.closest("a");
        if (link) link.setAttribute("aria-label", hasCount ? label + ", " + count + " " + descriptions[key] : label);
      });
    });
    updateCounts();
  }

  document.addEventListener("change", event => {
    if (event.target.matches(".bl-review-filters select[name=course_id]")) event.target.form.elements.task_id.value = "0";
  });
  const getRegions = () => Array.from(document.querySelectorAll("[data-bl-live][id]"));
  if (!getRegions().length) return;
  const canRefresh = region => {
    if (region.contains(document.activeElement) || region.querySelector("details[open]")) return false;
    if (Array.from(region.querySelectorAll('input[type="file"]')).some(input => input.files.length)) return false;
    const selection = document.getSelection();
    if (selection && !selection.isCollapsed && region.contains(selection.anchorNode)) return false;
    const history = region.querySelector("[data-bl-live-history]");
    return !history || history.scrollHeight - history.clientHeight - history.scrollTop <= 32;
  };
  const replace = (region, next) => {
    const top = region.scrollTop;
    const left = region.scrollLeft;
    region.replaceChildren(...next.childNodes);
    region.scrollTop = top;
    region.scrollLeft = left;
    const history = region.querySelector("[data-bl-live-history]");
    if (history) history.scrollTop = history.scrollHeight;
  };
  let saving = false;
  const refresh = poll(document.querySelector(".bl-messaging") ? 15000 : 30000, async (signal, options) => {
    if (saving) return;
    const current = location.href;
    const refreshUrl = new URL(current);
    refreshUrl.hash = "";
    refreshUrl.searchParams.set("bl_live", "1");
    const response = await fetch(refreshUrl, {signal, credentials: "same-origin", cache: "no-store", redirect: "error"});
    if (saving || current !== location.href || !response.ok || !response.headers.get("Content-Type")?.includes("text/html")) return;
    const updated = new DOMParser().parseFromString(await response.text(), "text/html");
    if (saving || current !== location.href) return;
    getRegions().forEach(region => {
      const next = updated.getElementById(region.id);
      if (!next?.hasAttribute("data-bl-live")) return;
      const indicator = Array.from(document.querySelectorAll("[data-bl-refresh]")).find(button => button.dataset.blRefresh === region.id);
      const changed = region.innerHTML !== next.innerHTML;
      if (!changed) {
        if (indicator) indicator.hidden = true;
        return;
      }
      if (region.hasAttribute("data-bl-live-defer") && document.querySelector("[data-bl-review-open]") && !options.force) {
        if (indicator) indicator.hidden = false;
        return;
      }
      if (!canRefresh(region)) return;
      replace(region, next);
      if (indicator) indicator.hidden = true;
    });
  });
  document.addEventListener("click", event => {
    if (!event.target.closest("[data-bl-refresh]")) return;
    updateCounts({force:true});
    refresh({force:true});
  });

  document.addEventListener("submit", async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches("[data-bl-submission-save], [data-bl-notice-read]")) return;
    event.preventDefault();
    if (saving) return;
    const submission = form.hasAttribute("data-bl-submission-save");
    const status = document.getElementById(submission ? "submission-save-status" : "notification-save-status");
    const body = new FormData(form, event.submitter);
    const button = event.submitter || form.querySelector("button");
    if (submission) body.set("submit_task","1");
    else body.set("action","read_all");
    saving = true;
    button.disabled = true;
    let submitted = false;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), submission ? 120000 : 20000);
    try {
      const signal = controller.signal;
      const response = await fetch(form.action, {
        method:"POST", body, signal, credentials:"same-origin",
        headers:{"Accept": submission ? "application/json" : "text/html"}
      });
      if (submission) {
        const result = await response.json();
        status.textContent = result.message;
        if (!response.ok) return;
        submitted = true;
        const nextPage = new URL(form.action);
        nextPage.searchParams.set("bl_live","1");
        const refreshed = await fetch(nextPage,{signal,credentials:"same-origin",cache:"no-store",redirect:"error"});
        const next = new DOMParser().parseFromString(await refreshed.text(),"text/html");
        const card = document.getElementById("task-"+result.task_id);
        const newCard = next.getElementById(card.id);
        if (!refreshed.ok || !newCard) throw new Error("Submission saved, task card unavailable");
        replace(card,newCard);
        card.querySelector("h3")?.focus({preventScroll:true});
      } else {
        const next = new DOMParser().parseFromString(await response.text(),"text/html");
        const list = document.getElementById("bl-live-notifications");
        const newList = next.getElementById(list.id);
        if (!response.ok || !response.redirected || !newList) throw new Error("Read request not confirmed");
        replace(list,newList);
        list.querySelector("[data-bl-notice-read] button")?.focus({preventScroll:true});
        status.textContent = "Notifications marked as read.";
      }
    } catch {
      status.textContent = submitted
        ? "Submission received. Refresh the page to see your receipt."
        : "Could not confirm the save. Check the latest information before retrying.";
    } finally {
      clearTimeout(timeout);
      button.disabled = false;
      saving = false;
      updateCounts({force:true});
      refresh({force:true});
    }
  });

  document.addEventListener("submit", async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches("[data-bl-review-save]")) return;
    event.preventDefault();
    if (saving) return;
    const body = new FormData(form, event.submitter);
    const controls = Array.from(form.querySelectorAll("button,input,textarea")).filter(control => !control.disabled);
    controls.forEach(control => { control.disabled = true; });
    saving = true;
    const status = document.getElementById("review-save-status");
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 15000);
    try {
      const response = await fetch(form.action, {method:"POST", body, signal:controller.signal, credentials:"same-origin"});
      const updated = new DOMParser().parseFromString(await response.text(), "text/html");
      if (response.status === 409) {
        status.textContent = updated.querySelector(".bl-review-detail [role=alert]")?.textContent.trim() ??
          "The review could not be saved.";
        const reload = document.createElement("a");
        reload.href = location.href;
        reload.textContent = " Open saved review";
        status.append(reload);
        return;
      }
      const next = updated.getElementById("review-workspace");
      const workspace = document.getElementById("review-workspace");
      if (!response.ok || !next || !response.redirected) throw new Error("Unexpected save response");
      history.replaceState(null,"",response.url);
      replace(workspace,next);
      const message = updated.getElementById("review-save-status")?.textContent.trim() || "Review saved.";
      document.getElementById("review-save-status").textContent = message;
      (workspace.querySelector("#review-detail-heading") || workspace.querySelector(".bl-review-filters input[name=q]"))?.focus({preventScroll:true});
    } catch {
      status.textContent = "Could not confirm the save. Your entries are still here. Check the saved review before retrying.";
    } finally {
      clearTimeout(timeout);
      controls.forEach(control => { control.disabled = false; });
      saving = false;
      updateCounts({force:true});
      refresh({force:true});
    }
  });
})();
