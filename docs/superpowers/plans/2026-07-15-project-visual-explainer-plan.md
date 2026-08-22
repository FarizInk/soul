# Project Documentation and Visual Explainer Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Refresh the project-facing Claude instructions (CLAUDE.md) and create a visual companion (docs/PROJECT_EXPLAINER.md) based on the actual repository architecture, package versions, and routing configuration.

**Architecture:** We will update `CLAUDE.md` to match the exact Laravel 13, Filament 5, Inertia 3, and Dentro YALR class-based routing conventions found in the codebase. Then, we will create `docs/PROJECT_EXPLAINER.md` containing Mermaid diagrams showing the system architecture, request lifecycle, routing, authentication flow, ERD data relationships, and a feature change checklist.

**Tech Stack:** Laravel Framework 13, Filament 5, Inertia 3, PHP, Vue 3, TypeScript, Dentro YALR, Tailwind v4, Mermaid.

## Global Constraints

- Do not rely on `CLAUDE.md` as a fact source while updating it.
- Keep documentation aligned with the current code, not aspirational architecture.
- Avoid unrelated refactors or source-code changes.
- Do not commit unless explicitly requested by the user.

---

### Task 1: Refurbish CLAUDE.md with Verified Stack, Versions, and Routing Conventions

**Files:**
- Modify: `/home/tungau/projects/fariz/soul/CLAUDE.md`

**Interfaces:**
- Consumes: Checked packages and files in the repository (composer.json, package.json, config/routes.php, app/Http/Routes/*.php).
- Produces: Updated /home/tungau/projects/fariz/soul/CLAUDE.md.

- [ ] **Step 1: Read the existing CLAUDE.md file to get the structure**

Run: Read `/home/tungau/projects/fariz/soul/CLAUDE.md`
Expected: Reads successfully.

- [ ] **Step 2: Prepare and write the new CLAUDE.md contents**

We will write a fully updated `CLAUDE.md` with:
- Laravel 13 + Filament 5 + Inertia 3 stack.
- Dentro YALR class-based routes in `app/Http/Routes/*.php` wired in `config/routes.php` (no `routes/web.php` or `routes/api.php` as primary sources).
- `Index` component for rendering the public home page.
- Notes module featuring soft deletes, pinning, link summarization with queued path (`SummarizeLinkJob` queue via 9router gateway `SummarizerService`).
- Auth flow (`auth.orApiKey` middleware, optional auth, admin role `is_admin = true` Filament dashboard access).

Write contents to `/home/tungau/projects/fariz/soul/CLAUDE.md`.
Expected: Write succeeds.

- [ ] **Step 3: Verification of CLAUDE.md update**

Verify `CLAUDE.md` text is updated correctly.
Run: Check that it references Laravel Framework `^13.0`, Filament `^5.0`, Inertia Laravel `^3.0`, and the `app/Http/Routes/*.php` pattern.
Expected: Output contains the updated versions and routing guidelines.

---

### Task 2: Create the Visual Explainer Markdown Document

**Files:**
- Create: `/home/tungau/projects/fariz/soul/docs/PROJECT_EXPLAINER.md`

**Interfaces:**
- Consumes: Refurbished CLAUDE.md and codebase structure.
- Produces: Visual companion `/home/tungau/projects/fariz/soul/docs/PROJECT_EXPLAINER.md` containing 5-6 Mermaid diagrams and clear textual guides.

- [ ] **Step 1: Draft the contents of docs/PROJECT_EXPLAINER.md**

Write contents to `/home/tungau/projects/fariz/soul/docs/PROJECT_EXPLAINER.md`. It must contain the following sections with valid Mermaid syntax:
1. **High-Level System Architecture** (Graph diagram)
2. **Request Lifecycle Flow** (Sequence diagram)
3. **Routing Configuration Flow** (Graph diagram)
4. **Authentication Flowchart** (Decision tree / flowchart)
5. **Database / Data Relations ERD** (Class Diagram representing tables and relations)
6. **Feature Change Checklist** (Reference table / checklist)

Write the complete content.
Expected: Write succeeds.

- [ ] **Step 2: Verify Mermaid diagram syntax**

Ensure there are no syntax errors in the Mermaid diagrams.
Run: Review all `mermaid` blocks in `/home/tungau/projects/fariz/soul/docs/PROJECT_EXPLAINER.md` to ensure they have correct starting tags (`graph TD`, `sequenceDiagram`, `classDiagram`, etc.) and valid syntax.
Expected: Syntax is completely valid.

- [ ] **Step 3: Self-review for contradictions**

Verify that `docs/PROJECT_EXPLAINER.md` is fully consistent with the updated `CLAUDE.md` and composer.json/package.json/codebase.
Expected: All details are consistent.
