import { apiFetch } from "./api/client.js";

export async function me() {
  try {
    const data = await apiFetch("/api/auth/me");
    return data.user;
  } catch {
    return null;
  }
}

export async function login(username, password) {
  const data = await apiFetch("/api/auth/login", {
    method: "POST",
    body: JSON.stringify({ username, password }),
  });
  return data.user;
}

export async function logout() {
  await apiFetch("/api/auth/logout", { method: "POST" });
}

export async function requireAuth() {
  let user = await me();
  if (user) return user;

  return new Promise((resolve) => {
    const overlay = document.createElement("div");
    overlay.style.cssText =
      "position:fixed;inset:0;display:grid;place-items:center;background:rgba(0,0,0,.6);z-index:9999;";
    overlay.innerHTML = `
      <form style="background:#fff;padding:2rem;border-radius:8px;display:grid;gap:1rem;min-width:280px;">
        <h2>Iniciar sesión</h2>
        <input name="username" placeholder="Usuario" required />
        <input name="password" type="password" placeholder="Contraseña" required />
        <button type="submit">Entrar</button>
        <p class="auth-error" style="color:#b00;margin:0;"></p>
      </form>`;
    document.body.appendChild(overlay);
    const form = overlay.querySelector("form");
    const error = overlay.querySelector(".auth-error");
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const data = new FormData(form);
      try {
        user = await login(data.get("username"), data.get("password"));
        overlay.remove();
        resolve(user);
      } catch (err) {
        error.textContent = "Credenciales inválidas";
      }
    });
  });
}