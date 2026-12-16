"use strict";
(() => {
 const form=document.getElementById("rubric-form"), rows=document.getElementById("rubric_rows"), template=document.getElementById("rubric-template"), total=document.getElementById("rubric-total"), add=document.getElementById("add_rubric");
 if(!form||!rows||!template||!total||!add)return;
 const optional=form.hasAttribute("data-optional-criteria");
 function update(){
  const inputs=[...rows.querySelectorAll('input[name="weight_percentage[]"]')];
  const sum=inputs.reduce((n,i)=>n+(Number(i.value)||0),0);
  const valid=(optional && inputs.length===0) || inputs.length>0 && inputs.every(i=>i.value!=="" && Number.isInteger(Number(i.value)) && Number(i.value)>=1 && Number(i.value)<=100) && sum===100;
  if (optional && inputs.length===0) total.textContent="No criteria added.";
  else total.textContent=`Total: ${sum}% — ${valid?"ready to save":"must equal 100% with valid whole-number weights"}.`;
  add.disabled=inputs.length>=30;
  rows.querySelectorAll("[data-remove]").forEach(b=>b.disabled=!optional&&inputs.length<=1);
  return valid;
 }
 add.addEventListener("click",()=>{if(rows.children.length>=30)return;rows.append(template.content.cloneNode(true));update();rows.lastElementChild.querySelector("input").focus();});
 rows.addEventListener("click",e=>{const b=e.target.closest("[data-remove]");if(b&&(optional||rows.children.length>1)){b.closest(".bl-rubric-row").remove();update();add.focus();}});
 rows.addEventListener("input",update);
 form.addEventListener("submit",e=>{if(!update()){e.preventDefault();total.setAttribute("tabindex","-1");total.focus();}});
 update();
})();
