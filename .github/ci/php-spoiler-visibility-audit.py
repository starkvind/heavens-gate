#!/usr/bin/env python3
"""Enforce that unreleased spoiler layers remain outside all public read models."""
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[2]
errors = []

def read(path):
    file = ROOT / path
    if not file.is_file():
        errors.append(f"Missing {path}")
        return ""
    return file.read_text(encoding="utf-8")

public = read("app/domains/spoilers/queries.php")
admin = read("app/domains/spoilers/admin.php")
controller = read("app/controllers/admin/admin_spoilers.php")
desktop = read("app/controllers/bio/bio_page.php")
mobile = read("app/mobile/controllers/character_detail_data.php")
desktop_view = read("app/views/characters/biography.php")
mobile_view = read("app/mobile/views/character_detail.php")
relations = read("app/domains/characters/detail_queries.php")
graph = read("app/domains/relationships/queries.php")
export = read("app/presentation/characters/biography_export.php")
registry = read("app/helpers/admin_sections.php")

# Neither a public page nor an API may read the private tables itself:
# authenticated Admin entry points are explicitly exempted.
for folder in ("app/controllers", "app/mobile", "app/views", "app/presentation", "app/helpers", "assets"):
    for file in (ROOT / folder).rglob("*"):
        if file.is_file() and file.suffix in {".php", ".js"}:
            if file.relative_to(ROOT).as_posix() in {"app/controllers/admin/admin_spoilers.php", "app/controllers/admin/admin_spoiler_entities.php"}:
                continue
            source = file.read_text(encoding="utf-8", errors="replace")
            if re.search(r"\b(?:fact_spoiler_layers|bridge_spoiler_character_relations)\b", source):
                errors.append(f"{file.relative_to(ROOT)} directly references spoiler storage")

# Public/API entry points must consume the domain read model, never the private
# tables. The only storage owners are the two spoiler domain modules above.
for file in (ROOT / "app").rglob("*.php"):
    relative = file.relative_to(ROOT).as_posix()
    if relative in {"app/domains/spoilers/admin.php", "app/domains/spoilers/entity_admin.php", "app/domains/spoilers/queries.php", "app/controllers/admin/admin_spoilers.php", "app/controllers/admin/admin_spoiler_entities.php"}:
        continue
    source = file.read_text(encoding="utf-8", errors="replace")
    if re.search(r"\b(?:fact_spoiler_layers|bridge_spoiler_character_relations)\b", source):
        errors.append(f"{relative} bypasses the spoiler storage boundary")

if "is_published = 1" not in public:
    errors.append("Public spoilers read model must require explicit publication")
if public.count("is_published = 1") < 5:
    errors.append("Public spoiler read paths must guard layer and element publication")
if public.count("sr.is_published = 1") < 2:
    errors.append("Public spoiler relations must require relation-level publication")
if "t.is_published = 1" not in public:
    errors.append("Public spoiler text fields must require field-level publication")
if "if (!$stmt) continue;" in public:
    errors.append("Public spoiler queries must fail closed when a query cannot be prepared")
if "sl.entity_id = sr.source_id" not in public:
    errors.append("Public spoiler relations must match their layer owner")
if "SELECT id, title, content_text" not in public:
    errors.append("Public text must be read only from the scoped published-layers query")
if "is_published = 0" not in admin and "VALUES ('character', ?, ?, ?, 0)" not in admin:
    errors.append("New spoiler layers must default to unpublished")
if "fact_spoiler_layer_publication_history" not in admin:
    errors.append("Admin spoiler service must persist publication history")
if "edit_unpublish" not in admin:
    errors.append("Editing a published layer must require an explicit republish")
if not re.search(r"SELECT target_id, is_published FROM bridge_spoiler_character_relations", admin):
    errors.append("Deleting a relation must resolve its target from storage")
if "hg_spoilers_admin_affected_character_ids" not in admin:
    errors.append("Publication changes must invalidate every affected character")
if "hg_spoilers_admin_set_text_field_visibility" not in admin or "hg_spoilers_admin_set_relation_visibility" not in admin:
    errors.append("Admin spoiler service must expose per-element visibility mutations")
if "$allowedEvents = ['publish', 'unpublish', 'edit_unpublish']" not in admin:
    errors.append("History events must stay compatible with the pre-existing event column")
if "'field', $fieldId" not in admin or "'relation', $relationId" not in admin:
    errors.append("Per-element visibility changes must be registered in history with subject scope")
if "subject_type" not in admin or "subject_id" not in admin:
    errors.append("Admin history must identify the changed layer, field or relation")
if "is_published, published_at" not in admin:
    errors.append("Admin schema probe must require element visibility columns")
if "subject_type, subject_id" not in admin:
    errors.append("Admin schema probe must require history scope columns")
if "hg_admin_require_session(false)" not in controller or "hg_admin_csrf_valid(" not in controller:
    errors.append("Spoiler editor must require authenticated Admin + CSRF for writes")
if "hg_spoilers_admin_schema_ready" not in controller:
    errors.append("Spoiler editor must fail closed before schema migration")
if "publish_field" not in controller or "publish_relation" not in controller:
    errors.append("Spoiler editor must expose per-element visibility actions")
if "admin_spoilers" not in registry:
    errors.append("Spoiler editor must have an explicit Admin route")
if "'admin_spoilers' => ['target' => 'admin_spoilers.php', 'normal' => true, 'ajax' => true]" not in registry:
    errors.append("Spoiler editor AJAX route must be enabled in the Admin registry")
if "hg_admin_is_ajax_request" not in controller or "hg_admin_json_success" not in controller or "hg_admin_json_error" not in controller:
    errors.append("Spoiler editor mutations must expose an authenticated AJAX JSON contract")
if re.search(r"\bconfirm\s*\(", controller):
    errors.append("Spoiler editor must not use native browser confirm dialogs")
spoiler_js_path = ROOT / "assets/js/admin/admin-spoilers.js"
if not spoiler_js_path.is_file():
    errors.append("Missing spoiler editor AJAX/UI script")
else:
    spoiler_js = spoiler_js_path.read_text(encoding="utf-8")
    if re.search(r"\b(?:window\.)?confirm\s*\(", spoiler_js):
        errors.append("Spoiler editor script must use the in-page confirmation modal")
    if "spoilerConfirmModal" not in controller or "spoilerConfirmModal" not in spoiler_js:
        errors.append("Spoiler editor must provide an in-page confirmation modal")
    if "HGAdminHttp" not in spoiler_js or "FormData" not in spoiler_js:
        errors.append("Spoiler editor script must send form mutations through AJAX")
if "spoiler-character-select" not in controller or "select2" not in controller:
    errors.append("Spoiler character selectors must be searchable")
if "hg_spoilers_admin_character_label" not in admin or "reality_id" not in admin or "chronicle_id" not in admin:
    errors.append("Spoiler character labels must include reality/chronicle identification")
if "campaign_id" in admin:
    errors.append("Spoiler character labels must not consume the retired campaign_id field")
if "hg_table_has_column" not in admin or "hg_table_exists" not in admin:
    errors.append("Spoiler character label schema probes must use the approved introspection helper")

# Admin-only storage and editorial helpers must never be reachable from public
# or API surfaces. Hidden content is visible only on Admin surfaces.
for file in (ROOT / "app").rglob("*.php"):
    relative = file.relative_to(ROOT).as_posix()
    if relative in {"app/domains/spoilers/admin.php", "app/domains/spoilers/entity_admin.php", "app/controllers/admin/admin_spoilers.php", "app/controllers/admin/admin_spoiler_entities.php"}:
        continue
    source = file.read_text(encoding="utf-8", errors="replace")
    if re.search(r"\bhg_spoilers_admin_", source) or re.search(r"spoilers/admin\.php", source):
        errors.append(f"{relative} must not consume Admin spoiler helpers or storage")
    if re.search(r"\$\s*(?:_GET|_POST|_REQUEST)\s*\[\s*['\"]admin['\"]\s*\]", source):
        errors.append(f"{relative} must not trust a client admin parameter")

for path in ("app/domains/spoilers/queries.php", "app/controllers/bio/bio_page.php", "app/mobile/controllers/character_detail_data.php"):
    source = read(path)
    if re.search(r"\b(?:hg_admin_is_authenticated|hg_admin_require_session|is_admin)\b", source):
        errors.append(f"{path} must keep public spoiler reads independent from admin session")

for label, source, needle in [
    ("desktop controller", desktop, "hg_spoilers_public_layers("),
    ("mobile controller", mobile, "hg_spoilers_public_layers("),
    ("desktop view", desktop_view, "$bioPublishedRevelations"),
    ("mobile view", mobile_view, "$mobilePublishedRevelations"),
    ("biography export", export, "$bioPublishedRevelations"),
    ("profile relations", relations, "hg_spoilers_public_character_relations("),
    ("public graph", graph, "hg_spoilers_public_graph_relations("),
]:
    if needle not in source:
        errors.append(f"{label} does not integrate released spoilers")

if "htmlspecialchars" not in controller:
    errors.append("Admin form contents must be escaped")
entity_controller = read("app/controllers/admin/admin_spoiler_entities.php")
entity_admin = read("app/domains/spoilers/entity_admin.php")
if "hg_admin_require_session(false)" not in controller or "require __DIR__ . '/admin_spoiler_entities.php'" not in controller:
    errors.append("Domain editor must be included only after Admin authentication")
if "hg_admin_csrf_valid(" not in entity_controller or "htmlspecialchars" not in entity_controller:
    errors.append("Domain editor must validate CSRF and escape output")
if "hg_spoilers_admin_transaction(" not in entity_admin or "hg_spoilers_entity_exists(" not in entity_admin:
    errors.append("Domain editor must validate targets and use atomic writes")
if "nl2br(h(" not in desktop_view or "nl2br(hg_mobile_bio_h(" not in mobile_view:
    errors.append("Public revealed text must be HTML-escaped")
if not (ROOT / "admin_docs/SPOILER_LAYERS_ROLLOUT.md").exists():
    errors.append("Spoiler rollout/migration contract missing")

if errors:
    for error in errors:
        print("ERROR:", error, file=sys.stderr)
    raise SystemExit(1)
print("Spoiler public/private separation and Admin boundary: PASS")
