import "../../css/apps/notebook.css";

import { announce } from "../store.js";
import { icon, escapeHtml, uid, armAction, formatRelativeTime, clearableInput } from "../ui.js";
import { apiFetch } from "../api/client.js";

const SAVE_DELAY = 500;

let notes = [];
let selectedId = null;
let query = "";
let saveTimer = null;
let pendingNote = null;

function normalize(note) {
  return {
    id: String(note.id),
    title: note.title || "",
    body: note.body || "",
    updatedAt: note.updated_at ? new Date(note.updated_at).getTime() : Date.now(),
    tags: note.tags || [],
  };
}

async function loadNotes() {
  const data = await apiFetch("/api/notes");
  notes = (data.notes || []).map(normalize);
  renderList();
  renderEditor();
}

function getNotes() {
  return notes;
}

function findNote(id) {
  return notes.find((note) => note.id === id) || null;
}

function renderList() {
  const list = document.getElementById("notebook-list");
  const count = document.getElementById("notebook-count");
  if (!list || !count) return;

  const sorted = [...notes].sort((a, b) => b.updatedAt - a.updatedAt);
  const filtered = sorted.filter((note) => {
    if (!query) return true;
    const haystack = `${note.title} ${note.body}`.toLowerCase();
    return haystack.includes(query.toLowerCase());
  });

  count.textContent = query
    ? `${filtered.length} de ${notes.length} nota${notes.length === 1 ? "" : "s"}`
    : `${notes.length} nota${notes.length === 1 ? "" : "s"}`;

  if (filtered.length === 0) {
    list.innerHTML = `<li class="empty-state empty-state--compact">
      ${icon("icon-note", { size: 24 })}
      <p class="empty-state__title">${notes.length === 0 ? "Sin notas" : "Sin coincidencias"}</p>
      <p class="empty-state__text">${notes.length === 0 ? "Crea la primera con «Nueva nota»." : "Prueba con otra búsqueda."}</p>
    </li>`;
    return;
  }

  list.innerHTML = filtered
    .map(
      (note) => `
      <li>
        <button class="notebook__item ${note.id === selectedId ? "is-selected" : ""}" type="button" data-id="${escapeHtml(note.id)}">
          <span class="notebook__item-title">${escapeHtml(note.title || "Sin título")}</span>
          <span class="notebook__item-preview">${escapeHtml((note.body || "").slice(0, 80))}</span>
        </button>
      </li>`
    )
    .join("");
}

function renderEditor() {
  const editor = document.getElementById("notebook-editor");
  if (!editor) return;

  const note = selectedId ? findNote(selectedId) : null;
  if (!note) {
    editor.innerHTML = `<div class="empty-state">
      ${icon("icon-note", { size: 32 })}
      <p class="empty-state__title">Ninguna nota abierta</p>
      <p class="empty-state__text">Elige una de la lista o crea una nueva.</p>
    </div>`;
    return;
  }

  editor.innerHTML = `
    <div class="notebook__editor-head">
      <label class="sr-only" for="notebook-title">Título de la nota</label>
      ${clearableInput(
        `<input class="notebook__title-input" id="notebook-title" type="text" maxlength="80" placeholder="Título de la nota" value="${escapeHtml(
          note.title
        )}" />`
      )}
      <button class="icon-button" id="notebook-delete" type="button" aria-label="Eliminar nota ${escapeHtml(note.title || "sin título")}">
        ${icon("icon-trash")}
      </button>
    </div>
    <label class="sr-only" for="notebook-body">Contenido de la nota</label>
    <textarea class="notebook__body" id="notebook-body" placeholder="Escribe aquí…">${escapeHtml(note.body)}</textarea>
    <p class="notebook__meta" id="notebook-meta">Editada ${formatRelativeTime(note.updatedAt)}</p>`;

  const titleInput = editor.querySelector("#notebook-title");
  const bodyInput = editor.querySelector("#notebook-body");
  const deleteButton = editor.querySelector("#notebook-delete");

  const scheduleSave = () => {
    window.clearTimeout(saveTimer);
    pendingNote = {
      ...note,
      title: titleInput.value,
      body: bodyInput.value,
      updatedAt: Date.now(),
    };
    saveTimer = window.setTimeout(async () => {
      const current = pendingNote;
      pendingNote = null;
      if (!current) return;
      try {
        const data = await apiFetch(`/api/notes/${current.id}`, {
          method: "PUT",
          body: JSON.stringify({ title: current.title, body: current.body }),
        });
        const idx = notes.findIndex((n) => n.id === current.id);
        if (idx >= 0) notes[idx] = normalize(data.note);
        renderList();
      } catch (e) {
        console.error(e);
      }
    }, SAVE_DELAY);
  };

  titleInput.addEventListener("input", scheduleSave);
  bodyInput.addEventListener("input", scheduleSave);

  armAction(deleteButton, {
    label: deleteButton.getAttribute("aria-label"),
    confirmLabel: "Confirmar eliminación",
    onConfirm: async () => {
      window.clearTimeout(saveTimer);
      pendingNote = null;
      try {
        await apiFetch(`/api/notes/${note.id}`, { method: "DELETE" });
        notes = notes.filter((n) => n.id !== note.id);
        selectedId = null;
        renderList();
        renderEditor();
        announce("Nota eliminada");
      } catch (e) {
        console.error(e);
      }
    },
  });
}

function flushPendingSave() {
  window.clearTimeout(saveTimer);
  if (!pendingNote) return;
  const current = pendingNote;
  pendingNote = null;
  apiFetch(`/api/notes/${current.id}`, {
    method: "PUT",
    body: JSON.stringify({ title: current.title, body: current.body }),
  }).catch(console.error);
}

function selectNote(id) {
  flushPendingSave();
  selectedId = id;
  renderList();
  renderEditor();
}

export default {
  meta: { title: "Notebook" },
  render(root) {
    root.innerHTML = `
      <section class="app app--notebook">
        <header class="app__header">
          <div>
            <h1 class="app__title">Notebook</h1>
          </div>
          <div class="notebook__toolbar">
            <label class="field__label sr-only" for="notebook-search">Buscar notas</label>
            ${clearableInput(`
            <span class="input-with-icon">
              ${icon("icon-search", { size: 16 })}
              <input class="field__control" id="notebook-search" type="search" placeholder="Buscar…" autocomplete="off" />
            </span>`)}
            <button class="button button--primary" id="notebook-new" type="button">${icon("icon-plus")}<span>Nueva nota</span></button>
          </div>
        </header>

        <div class="notebook__layout">
          <aside class="notebook__list-pane">
            <p class="notebook__count" id="notebook-count"></p>
            <ul class="notebook__list" id="notebook-list"></ul>
          </aside>
          <section class="notebook__editor card" id="notebook-editor"></section>
        </div>
      </section>`;

    renderList();
    renderEditor();

    root.querySelector("#notebook-search").addEventListener("input", (event) => {
      query = event.target.value;
      renderList();
    });

    root.querySelector("#notebook-new").addEventListener("click", async () => {
      flushPendingSave();
      try {
        const data = await apiFetch("/api/notes", {
          method: "POST",
          body: JSON.stringify({ title: "", body: "" }),
        });
        const note = normalize(data.note);
        notes = [note, ...notes];
        selectedId = note.id;
        renderList();
        renderEditor();
        const titleInput = root.querySelector("#notebook-title");
        if (titleInput) titleInput.focus();
        announce("Nota creada");
      } catch (e) {
        console.error(e);
      }
    });

    root.querySelector("#notebook-list").addEventListener("click", (event) => {
      const button = event.target.closest("[data-id]");
      if (!button) return;
      selectNote(button.dataset.id);
    });

    loadNotes().catch(console.error);

    return () => {
      flushPendingSave();
      notes = [];
      selectedId = null;
    };
  },
};