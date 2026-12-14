document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector("#registerForm");
  if (!form) return;

  const statusBox = document.querySelector("#formStatus");

  const map = {
    nom: { input: "#nom", err: "#nomError" },
    prenom: { input: "#prenom", err: "#prenomError" },
    email: { input: "#email", err: "#emailError" },
    password: { input: "#password", err: "#passwordError" },
    confirm_password: { input: "#confirm_password", err: "#confirmPasswordError" },
    telephone: { input: "#telephone", err: "#telephoneError" },
  };

  function setStatus(type, msg) {
    if (!statusBox) return;
    if (!msg) {
      statusBox.className = "alert d-none";
      statusBox.textContent = "";
      return;
    }
    statusBox.className = `alert alert-${type}`;
    statusBox.textContent = msg;
  }

  function clearFeedback() {
    Object.keys(map).forEach((k) => {
      const input = document.querySelector(map[k].input);
      const err = document.querySelector(map[k].err);
      if (input) {
        input.classList.remove("is-invalid", "is-valid");
        input.removeAttribute("aria-invalid");
      }
      if (err) err.textContent = "";
    });
    setStatus(null, "");
  }

  function applyServerResult(data) {
    if (data.values && data.values.telephone) {
      const telInput = document.querySelector("#telephone");
      if (telInput) telInput.value = data.values.telephone;
    }

    Object.keys(map).forEach((k) => {
      const input = document.querySelector(map[k].input);
      const err = document.querySelector(map[k].err);
      const msg = (data.errors && data.errors[k]) ? data.errors[k] : "";

      if (input) {
        input.setAttribute("aria-invalid", msg ? "true" : "false");
        if (msg) {
          input.classList.add("is-invalid");
          input.classList.remove("is-valid");
        } else if (input.value.trim() === "") {
          input.classList.remove("is-invalid", "is-valid");
        } else {
          input.classList.remove("is-invalid");
          input.classList.add("is-valid");
        }
      }
      if (err) err.textContent = msg;
    });

    if (data.errors && data.errors._global) {
      setStatus("warning", data.errors._global);
    } else {
      setStatus(null, "");
    }
  }

  async function callValidate() {
    const fd = new FormData(form);
    const res = await fetch("/api/validate/register", {
      method: "POST",
      body: fd,
      headers: { "X-Requested-With": "XMLHttpRequest" },
    });
    if (!res.ok) throw new Error("Erreur serveur lors de la validation.");
    return res.json();
  }

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    clearFeedback();

    const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
    if (submitBtn) {
      if (!submitBtn.dataset.originalLabel) {
        submitBtn.dataset.originalLabel = submitBtn.tagName === "INPUT" ? submitBtn.value : submitBtn.textContent;
      }
      submitBtn.disabled = true;
      if (submitBtn.tagName === "INPUT") submitBtn.value = "Validation…";
      else submitBtn.textContent = "Validation…";
    }

    try {
      const data = await callValidate();
      applyServerResult(data);

      if (data.ok) {
        setStatus("success", "Validation OK ✅ Envoi en cours...");
        if (submitBtn) {
          if (submitBtn.tagName === "INPUT") submitBtn.value = "Envoi en cours…";
          else submitBtn.textContent = "Envoi en cours…";
        }
        HTMLFormElement.prototype.submit.call(form);
      } else {
        setStatus("danger", "Veuillez corriger les erreurs.");
        form.dispatchEvent(new CustomEvent("kibo:enable-submit", { bubbles: true }));
      }
    } catch (err) {
      setStatus("warning", err.message || "Une erreur est survenue.");
      form.dispatchEvent(new CustomEvent("kibo:enable-submit", { bubbles: true }));
    }
  });

  Object.keys(map).forEach((k) => {
    const el = document.querySelector(map[k].input);
    if (!el) return;
    el.addEventListener("blur", async () => {
      try {
        const data = await callValidate();
        applyServerResult(data);
      } catch (err) {
        setStatus("warning", err.message || "Impossible de vérifier les informations pour le moment.");
      }
    });
  });
});