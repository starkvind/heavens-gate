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
    "delete resolves target from DB": "SELECT target_id FROM bridge_spoiler_character_relations" in admin,
    "all affected characters are touched": "hg_spoilers_admin_affected_character_ids" in admin and "hg_content_touch_many" in admin,
    "public layers require publication": public.count("is_published = 1") >= 1,
    "public relation owner invariant": "sl.entity_id = sr.source_id" in public,
    "admin schema fails closed": "hg_spoilers_admin_schema_ready" in controller and "fact_spoiler_layer_publication_history" in admin,
    "production schema documented": "INT UNSIGNED" in rollout and "utf8mb4_unicode_ci" in rollout,
}
for name, ok in checks.items():
    if not ok:
        errors.append(name)

for path in (ROOT / "app/controllers").rglob("*.php"):
    source = path.read_text(encoding="utf-8", errors="replace")
    if re.search(r"\b(?:fact_spoiler_layers|bridge_spoiler_character_relations)\b", source):
        errors.append(f"public/controller storage bypass: {path.relative_to(ROOT)}")

if errors:
    raise SystemExit("Spoiler regressions: " + "; ".join(errors))
print("Spoiler regression checks passed")
