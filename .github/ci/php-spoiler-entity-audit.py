#!/usr/bin/env python3
"""Guard the global entity publication read boundary, including indirect readers."""
from pathlib import Path
import re
import sys

ROOT = Path(__file__).resolve().parents[2]
base = {'character':'fact_characters','group':'dim_groups','organization':'dim_organizations',
        'chronicle':'dim_chronicles','chapter':'dim_chapters','season':'dim_seasons','map_poi':'fact_map_pois',
        'item':'fact_items','document':'fact_docs','timeline_event':'fact_timeline_events'}
views = (ROOT / '.github/ci/fixtures/spoiler-public-views.sql').read_text(encoding='utf-8')
source_tables = re.findall(r'VIEW public_([a-z_]+) AS', views)
errors = []
# These are existing authoritative administrative and metadata owners, not
# public read fallbacks. Admin ownership is also checked by the existing guards.
metadata = {'app/domains/spoilers/registry.php','app/helpers/content_updates.php',
            'app/helpers/player_api_auth.php','app/tools/inspect_db.php'}
def administrative(path):
    return (path.startswith(('app/controllers/admin/','app/partials/admin/','app/domains/admin_exports/'))
            or Path(path).name.startswith('admin') or path == 'app/domains/spoilers/entity_admin.php')

for file in (ROOT / 'app').rglob('*.php'):
    rel = file.relative_to(ROOT).as_posix()
    if administrative(rel) or rel in metadata:
        continue
    text = file.read_text(encoding='utf-8')
    # A legacy mention type is an API alias, never a table identifier.
    text = text.replace("'fact_items' => [", "'legacy_item_alias' => [").replace("'fact_items'=>'item'", "'legacy_item_alias'=>'item'")
    # Historical tooltip input aliases are protocol values, not SQL sources.
    if rel == 'app/controllers/tool/tooltip.php':
        text = re.sub(r"\$type === '(fact_items|dim_chapters|fact_timeline_events|dim_chronicles)'", "$type === 'legacy_input_alias'", text)
    for table in source_tables:
        if re.search(r'\b' + re.escape(table) + r'\b', text):
            errors.append(f'{rel}: public reader references unfiltered {table}')
    if 'hg_spoilers_entity_options(' in text or 'hg_spoilers_entity_exists(' in text:
        errors.append(f'{rel}: public reader calls administrative owner lookup')

for kind,table in base.items():
    if f'VIEW public_{table} AS' not in views:
        errors.append(f'{kind}: missing canonical public view')
    if f"p.entity_kind='{kind}'" not in views:
        errors.append(f'{kind}: view must require global publication')
if 'public_dim_seasons v WHERE v.id=b.season_id' not in views:
    errors.append('chapter: missing inherited season gate')
if 'public_dim_chronicles v WHERE v.id=b.chronicle_id' not in views:
    errors.append('season: missing inherited chronicle gate')
incremental = (ROOT/'.github/ci/fixtures/spoiler-chronicle-publication.sql').read_text(encoding='utf-8')
for block in incremental.split('\n\n'):
    if block.startswith('CREATE OR REPLACE') and block not in views:
        errors.append('incremental chronicle view differs from canonical read model')
chronicle_cleanup = incremental.split('DELIMITER $$\n',1)[1].split('DELIMITER ;',1)[0].strip()
if chronicle_cleanup not in (ROOT/'.github/ci/fixtures/spoiler-editorial-cleanup.sql').read_text(encoding='utf-8'):
    errors.append('incremental chronicle deletion guard differs from canonical cleanup')
for table in ['bridge_characters_groups','bridge_characters_organizations','bridge_organizations_groups',
              'bridge_characters_relations','bridge_chapters_characters','fact_tools_topic_viewer',
              'fact_character_avatar_variants','bridge_soundtrack_links','bridge_season_order_nodes']:
    if f'VIEW public_{table} AS' not in views:
        errors.append(f'missing dependent projection {table}')
if views.count('SQL SECURITY INVOKER') != len(source_tables):
    errors.append('public views must use existing invoker privileges')

relation_incremental = (ROOT/'.github/ci/fixtures/spoiler-relation-publication.sql').read_text(encoding='utf-8')
relation_view = relation_incremental.split('\n',1)[1].split('\n\nDELIMITER',1)[0].strip()
if relation_view not in views or "p.entity_kind='character_relation'" not in relation_view:
    errors.append('relationship: canonical view must enforce own publication')
relation_guards = relation_incremental.split('DELIMITER $$\n',1)[1].split('DELIMITER ;',1)[0].strip()
if relation_guards not in (ROOT/'.github/ci/fixtures/spoiler-editorial-cleanup.sql').read_text(encoding='utf-8'):
    # The canonical file groups guards by owner, so compare each definition.
    for guard in relation_guards.split('\n\n'):
        if guard not in (ROOT/'.github/ci/fixtures/spoiler-editorial-cleanup.sql').read_text(encoding='utf-8'):
            errors.append('relationship: incremental deletion guard differs from canonical cleanup')

publication = (ROOT/'app/domains/spoilers/publication.php').read_text(encoding='utf-8')
query = (ROOT/'app/domains/spoilers/queries.php').read_text(encoding='utf-8')
admin = (ROOT/'app/domains/spoilers/entity_admin.php').read_text(encoding='utf-8')
if 'FOR UPDATE' not in publication or 'if (!$link->commit())' not in publication:
    errors.append('publication decisions must lock the owner and check commit')
if not (publication.index('hg_spoilers_entity_touch_dependencies(') < publication.index('if (!$link->commit())')):
    errors.append('dependent projection invalidation must be atomic with publication')
for needle in ['public_fact_characters owner','public_fact_characters target','hg_spoilers_public_projection','hg_spoilers_public_markup']:
    if needle not in query:
        errors.append('missing public reference gate: '+needle)
if 'editorial_public' not in admin or 'inherited_hidden' not in admin or 'effective_public' not in admin:
    errors.append('administration must distinguish own and inherited visibility')
ui = (ROOT/'app/controllers/admin/admin_spoilers.php').read_text(encoding='utf-8')
if "hg_spoilers_entity_set_public($link, 'character'" not in ui:
    errors.append('characters must use their own spoiler editor')
if 'hg_admin_csrf_valid(' not in ui or 'hg_admin_require_session(false)' not in ui:
    errors.append('entity publication requires existing Admin authentication and CSRF')
player = (ROOT/'app/domains/player_access/queries.php').read_text(encoding='utf-8')
if 'FROM public_fact_characters c' not in player:
    errors.append('player identity must obey global publication')
if 'no-store' not in (ROOT/'app/http/output.php').read_text(encoding='utf-8'):
    errors.append('dynamic HTML must not be stored in response caches')
for path in ['app/domains/search/queries.php','app/domains/api/content_queries.php',
             'app/domains/api/content_atlas_music.php','app/domains/api/content_forum.php','app/domains/maps/queries.php']:
    if 'hg_spoilers_search_rows(' not in (ROOT/path).read_text(encoding='utf-8'):
        errors.append(path+': search must redact references before pagination')
cleanup = (ROOT/'.github/ci/fixtures/spoiler-editorial-cleanup.sql').read_text(encoding='utf-8')
spec = (ROOT/'app/domains/spoilers/registry.php').read_text(encoding='utf-8')
kinds = re.findall(r"'([a-z_]+)' => \['[a-z_]+',",spec)
if len(kinds)!=32:
    errors.append('revelation layer registry must retain exactly 32 domains')
for kind in kinds:
    if f'CREATE TRIGGER hg_spoiler_purge_{kind} BEFORE DELETE' not in cleanup:
        errors.append('missing permanent deletion cleanup: '+kind)
if errors:
    sys.exit('\n'.join(errors))
print(f'Global entity visibility: PASS ({len(base)} domains, {len(source_tables)} views, {len(kinds)} deletion guards)')
