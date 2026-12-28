#!/usr/bin/env python3
"""Static regression checks for the spoiler editorial boundary."""
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[2]


def read(path: str) -> str:
    return (ROOT / path).read_text(encoding="utf-8")


admin = read("app/domains/spoilers/admin.php")
controller = read("app/controllers/admin/admin_spoilers.php")
public = read("app/domains/spoilers/queries.php")
rollout = read("admin_docs/SPOILER_LAYERS_ROLLOUT.md")
errors = []

checks = {
    "publish/retract history": "fact_spoiler_layer_publication_history" in admin,
    "edit requires republish": "edit_unpublish" in admin and "is_published = 0" in admin,
    "delete resolves target from DB": re.search(r"SELECT target_id, is_published FROM bridge_spoiler_character_relations", admin) is not None,
    "all affected characters are touched": "hg_spoilers_admin_affected_character_ids" in admin and "hg_content_touch_many" in admin,
    "new layers default hidden": "VALUES ('character', ?, ?, ?, 0)" in admin,
    "new fields default hidden": "VALUES (?, ?, ?, ?, ?, 0, NULL)" in admin,
    "new relations default hidden": "VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, NULL)" in admin,
    "field visibility is transactional": "hg_spoilers_admin_set_text_field_visibility_atomic" in admin,
    "relation visibility is transactional": "hg_spoilers_admin_set_relation_visibility_atomic" in admin,
    "visibility changes recorded": all(token in admin for token in ("'field', $fieldId", "'relation', $relationId", "$allowedEvents = ['publish', 'unpublish', 'edit_unpublish']")),
    "visibility history scoped": "subject_type, subject_id" in admin,
    "public layers require publication": public.count("is_published = 1") >= 5 and "AND is_published = 1" in public,
    "public fields require publication": "t.is_published = 1" in public,
    "public relations require publication": public.count("sr.is_published = 1") >= 2,
    "public relation owner invariant": "sl.entity_id = sr.source_id" in public,
    "admin schema fails closed": "hg_spoilers_admin_schema_ready" in controller and all(
        token in admin for token in ("is_published, published_at", "subject_type, subject_id", "fact_spoiler_layer_publication_history")
    ),
    "admin writes stay authenticated": "hg_admin_require_session(false)" in controller and "hg_admin_csrf_valid(" in controller,
    "production schema documented": all(
        token in rollout for token in ("INT UNSIGNED", "utf8mb4_unicode_ci", "is_published", "subject_type")
    ),
}
for name, ok in checks.items():
    if not ok:
        errors.append(name)

for path in (ROOT / "app/controllers").rglob("*.php"):
    if path.relative_to(ROOT).as_posix() == "app/controllers/admin/admin_spoilers.php":
        continue
    source = path.read_text(encoding="utf-8", errors="replace")
    if re.search(r"\b(?:fact_spoiler_layers|bridge_spoiler_character_relations|fact_spoiler_layer_texts)\b", source):
        errors.append(f"public/controller storage bypass: {path.relative_to(ROOT)}")

for path in (ROOT / "app").rglob("*.php"):
    relative = path.relative_to(ROOT).as_posix()
    if relative in {"app/domains/spoilers/admin.php", "app/controllers/admin/admin_spoilers.php"}:
        continue
    source = path.read_text(encoding="utf-8", errors="replace")
    if re.search(r"\bhg_spoilers_admin_", source) or re.search(r"spoilers/admin\.php", source):
        errors.append(f"Admin spoiler surface leaks into public path: {relative}")

if errors:
    raise SystemExit("Spoiler regressions: " + "; ".join(errors))
print("Spoiler regression checks passed")
