"use strict";
(() => {
  const root=document.body;
  if(!root.classList.contains("bl-b8-portal")) return;
  const main=document.getElementById("current_c");
  const menu=document.getElementById("menuDivID");
  const profile=document.getElementById("profileDivID");
  const menuButton=document.querySelector(".headerDiv .menuBtn");
  const profileButton=document.querySelector(".headerDiv .profileBtn");
  const setup=(button,panel,label,toggle,expanded)=>{
    if(!button||!panel)return;
    // Replace the known inline image handler; no form or data actions are touched.
    button.removeAttribute("onclick");
    button.setAttribute("role","button");button.tabIndex=0;
    button.setAttribute("aria-label",label);button.setAttribute("aria-controls",panel.id);
    const sync=()=>button.setAttribute("aria-expanded",String(expanded()));
    const activate=()=>{toggle();sync();};
    button.addEventListener("click",activate);
    button.addEventListener("keydown",e=>{if(e.key==="Enter"||e.key===" "){e.preventDefault();activate();}});
    new MutationObserver(sync).observe(panel,{attributes:true,attributeFilter:["class"]});sync();
    panel.addEventListener("keydown",e=>{if(e.key==="Escape"&&expanded()){e.preventDefault();activate();button.focus();}});
  };
  setup(menuButton,menu,"Toggle navigation",()=>menu.classList.toggle("bl-b8-hidden"),()=>!menu.classList.contains("bl-b8-hidden"));
  setup(profileButton,profile,"Toggle account menu",()=>profile.classList.toggle("show"),()=>profile.classList.contains("show"));
  if(profile&&profileButton)document.addEventListener("click",e=>{if(!profile.contains(e.target)&&!profileButton.contains(e.target))profile.classList.remove("show");});
  if(main){
    main.setAttribute("role","main"); main.tabIndex=-1;
    const skip=document.createElement("a");skip.className="bl-b8-skip";skip.href="#current_c";skip.textContent="Skip to content";root.prepend(skip);
    // Only data tables with headers, not layout tables in account forms. Avoid nested wrappers.
    main.querySelectorAll("table").forEach((table,i)=>{
      if(!table.querySelector("th")||table.closest(".bl-b4-table,.bl-table-wrap,.bl-b8-scroll")||table.parentElement.closest("table"))return;
      const wrapper=document.createElement("div");wrapper.className="bl-b8-scroll";wrapper.tabIndex=0;wrapper.setAttribute("role","region");wrapper.setAttribute("aria-label",table.caption?.textContent.trim()||`Scrollable table ${i+1}`);
      table.before(wrapper);wrapper.append(table);
    });
  }
})();
