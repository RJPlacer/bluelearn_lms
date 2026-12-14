"use strict";
(() => {
  const history = document.getElementById("bl-message-history");
  if (history && history.dataset.latest === "1") history.scrollTop = history.scrollHeight;
  const message = document.getElementById("bl-message"), count = document.getElementById("bl-message-count");
  if (message && count) {
    const update = () => { count.textContent = `${message.value.length} / 2,000 characters`; };
    message.addEventListener("input", update); update();
  }
})();
