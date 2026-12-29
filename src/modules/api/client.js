const API_BASE =
  (typeof window !== "undefined" && window.DESKPRO_API_BASE) ||
  (import.meta.env && import.meta.env.DEV ? "http://localhost:8000" : "");

export async function apiFetch(path, options = {}) {
  const response = await fetch(API_BASE + path, {
    credentials: "include",
    headers: { "Content-Type": "application/json", ...(options.headers || {}) },
    ...options,
  });
  if (!response.ok) {
    const text = await response.text();
    throw new Error(text || response.statusText);
  }
  if (response.status === 204) return null;
  return response.json();
}

export { API_BASE };
