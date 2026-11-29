document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("form.resolution-form").forEach((form) => {
    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      const alert = form.querySelector(".form-alert");
      alert.classList.add("d-none");
      const payload = Object.fromEntries(new FormData(form).entries());
      ["id", "rating"].forEach((k) => { if (payload[k] !== undefined) payload[k] = Number(payload[k]); });
      const button = form.querySelector("button[type=submit],button:not([type])");
      if (button) button.disabled = true;
      try { await ICARS.http.post(form.dataset.endpoint, payload); window.location.reload(); }
      catch (error) { alert.textContent = error.message; alert.classList.remove("d-none"); if (button) button.disabled = false; }
    });
  });
  document.querySelectorAll("form.evidence-form").forEach((form) => {
    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      const alert = form.querySelector(".form-alert"); alert.classList.add("d-none");
      const button = form.querySelector("button"); if (button) button.disabled = true;
      try { await ICARS.http.post(form.dataset.endpoint, new FormData(form)); window.location.reload(); }
      catch (error) { alert.textContent = error.message; alert.classList.remove("d-none"); if (button) button.disabled = false; }
    });
  });
});
