from pathlib import Path
import re, sys
root=Path(__file__).resolve().parents[1]
required=["ACCEPTANCE-CRITERIA.md","AGENTS.md","ANTI-BYPASS.md","API.md","ARCHITECTURE.md","BUSINESS-MODEL.md","CHANGELOG.md","COMPETITIVE-PARITY.md","COMPETITOR-ANALYSIS.md","DATA-ISOLATION.md","DATABASE.md","DECISIONS.md","DESIGN-SYSTEM.md","DESKTOP-SPECIFICATION.md","DEVELOPMENT-PLAN.md","DISASTER-RECOVERY.md","DOCUMENT-INDEX.md","ERP-SPECIFICATION.md","FEATURES.md","FINANCIAL-RULES.md","GLOBAL-CATALOG.md","LEGAL-COMPLIANCE.md","MARKETPLACE-SPECIFICATION.md","MASTER-PROMPT.md","MOBILE-SPECIFICATION.md","PAYMENT-INTEGRATION.md","PERFORMANCE.md","POS-SPECIFICATION.md","PRICING-ENGINE.md","PROJECT-CONSTITUTION.md","PROJECT-MEMORY.md","PROJECT-STATUS.md","README.md","RELEASE-CHECKLIST.md","REMOTE-SUPPORT.md","SCREEN-INVENTORY.md","SDK.md","SECTOR-REQUIREMENTS.md","SECTOR-VALIDATION.md","SECURITY.md","SESSION-HANDOFF.md","SPECIFICATION-AUDIT.md","SYNC-PROTOCOL.md","TECHNOLOGY-STACK.md","TEST-PLAN.md","TEST-RESULTS.md","THREAT-MODEL.md","UNIVERSAL-HUB-INTEGRATION.md"]
for name in required:
    path=root/name
    assert path.is_file() and len(path.read_text(encoding="utf-8"))>100, name
plan=(root/'DEVELOPMENT-PLAN.md').read_text(encoding='utf-8')
features=(root/'FEATURES.md').read_text(encoding='utf-8')
acceptance=(root/'ACCEPTANCE-CRITERIA.md').read_text(encoding='utf-8')
assert re.findall(r'^\| (\d{2})/80 \|',plan,re.M)==[f'{i:02}' for i in range(1,81)]
assert re.findall(r'^\| F(\d{2}) \|',features,re.M)==[f'{i:02}' for i in range(1,81)]
assert re.findall(r'^\| AC(\d{2}) \|',acceptance,re.M)==[f'{i:02}' for i in range(1,81)]
assert 'pazardayiz.com.tr' in (root/'README.md').read_text(encoding='utf-8')
assert 'UH01–UH16' in (root/'UNIVERSAL-HUB-INTEGRATION.md').read_text(encoding='utf-8')
assert 'UX01–UX08' in (root/'UNIVERSAL-HUB-INTEGRATION.md').read_text(encoding='utf-8')
print('PASS: 48 required documents, 80 sessions, 80 F and 80 AC groups, domain, Hub references')
if '--documents-only' not in sys.argv:
    design=(root/'DESIGN-SYSTEM.md').read_text(encoding='utf-8')
    decisions=(root/'DECISIONS.md').read_text(encoding='utf-8')
    for term in ('konsept 2','Gökyüzü mavisi','sarı','beyaz','lacivert','Manrope','sarı alışveriş çantası','D14'):
        assert term.casefold() in design.casefold(), term
    for key in ('D03','D13','D14'):
        assert re.search(r'^\| '+key+r' \| Onaylı \|',decisions,re.M), key
    assert 'yazılı şartnamesi' in acceptance and 'PNG ve checksum kabul şartı değildir' in acceptance
    assert 'Public' in (root/'PROJECT-MEMORY.md').read_text(encoding='utf-8')
    print('PASS: approved concept 2 and decision/acceptance consistency (D14)')
    research=(root/'COMPETITOR-ANALYSIS.md').read_text(encoding='utf-8')
    parity=(root/'COMPETITIVE-PARITY.md').read_text(encoding='utf-8')
    for provider in ('Trendyol','Hepsiburada','n11','Amazon','Çiçeksepeti','Pazarama'):
        assert provider in research, provider
    assert research.count('https://')>=12 and 'UNKNOWN' in research
    for i in range(1,9):
        key=f'R02-{i:02}'
        assert key in research and key in parity, key
    for key in ('D15','D16','D17'):
        assert key in decisions, key
    assert '04/80' in (root/'LEGAL-COMPLIANCE.md').read_text(encoding='utf-8')
    assert 'Hub vekili' in (root/'ARCHITECTURE.md').read_text(encoding='utf-8')
    assert 'salt okunur' in (root/'ANTI-BYPASS.md').read_text(encoding='utf-8')
    print('PASS: AC02 source matrix, R02-01..08, D15..17, architecture and legal gate')

    sectors=(root/'SECTOR-REQUIREMENTS.md').read_text(encoding='utf-8')
    validation=(root/'SECTOR-VALIDATION.md').read_text(encoding='utf-8')
    for i in range(1,9):
        key=f'R03-{i:02}'
        assert key in sectors and key in validation, key
    for i in range(1,8):
        assert f'S03-{i:02}' in sectors
    assert sectors.count('https://')>=10 and 'UNKNOWN' in sectors
    for key in ('D18','D19','D20','D21'):
        assert key in decisions and key in (root/'PROJECT-MEMORY.md').read_text(encoding='utf-8'), key
    catalog=(root/'GLOBAL-CATALOG.md').read_text(encoding='utf-8')
    for term in ('barkoddan bağımsız','Buy Box','sıfır denetimsiz yayın','idempotency'):
        assert term in catalog, term
    market=(root/'MARKETPLACE-SPECIFICATION.md').read_text(encoding='utf-8')
    for term in ('Google Merchant Center','XML sitemap','JSON-LD','organik trafik','fiyat geçmişi','Open Graph','Akakçe/Cimri'):
        assert term in market, term
    assert 'fiyat nedeniyle' in (root/'PROJECT-MEMORY.md').read_text(encoding='utf-8')
    print('PASS: AC03 sector matrix, source/test traceability, D18–D21, catalog and visibility requirements')

    legal=(root/'LEGAL-COMPLIANCE.md').read_text(encoding='utf-8')
    tests=(root/'TEST-PLAN.md').read_text(encoding='utf-8')
    for i in range(1,13):
        key=f'R04-{i:02}'
        assert key in legal and key in tests, key
    for i in range(1,12):
        assert f'S04-{i:02}' in legal
    for key in ('OPEN-04A','OPEN-04B','OPEN-04C','OPEN-04D','OPEN-04E','OPEN-04F'):
        assert key in legal, key
    for term in ('default OFF','01.08.2026','10 gün','%1','72 saat','14 gün','5 iş günü','6493','ETBİS','UNKNOWN'):
        assert term in legal, term
    assert legal.count('https://')>=20
    assert 'fiyat gerekçeli yaptırım' in legal.lower()
    assert 'default OFF' in (root/'ANTI-BYPASS.md').read_text(encoding='utf-8')
    assert 'R04-09' in (root/'FINANCIAL-RULES.md').read_text(encoding='utf-8')
    assert 'R04-08' in (root/'PAYMENT-INTEGRATION.md').read_text(encoding='utf-8')
    assert 'R04-07' in (root/'DATA-ISOLATION.md').read_text(encoding='utf-8')
    assert 'R04-10' in (root/'POS-SPECIFICATION.md').read_text(encoding='utf-8')
    print('PASS: AC04 source and test matrix, legal blockers, default-off gates and financial/privacy/fiscal traceability')

    screens=(root/'SCREEN-INVENTORY.md').read_text(encoding='utf-8')
    assert re.findall(r'^\| W05-(\d{2}) \|',screens,re.M)==[f'{i:02}' for i in range(1,31)]
    for key in ('Masaüstü wireframe','Mobil wireframe','320/390/768/1024/1440','D23/D24','canonical'):
        assert key in screens, key
    for i in range(1,11):
        assert f'C05-{i:02}' in design
        assert f'R05-{i:02}' in tests and f'R05-{i:02}' in market
    for key in ('#CDEBFA','#FFCA08','#FFFFFF','#102A58','WCAG 2.2','Manrope'):
        assert key in design, key
    for key in ('D22','D23','D24'):
        assert key in decisions and key in (root/'PROJECT-MEMORY.md').read_text(encoding='utf-8'), key
    for key in ('150/150','PNG/checksum','AC05:'):
        assert key in acceptance, key
    assert 'ProductGroup' in market and 'D22–D24' in market
    assert 'default OFF' in legal
    print('PASS: AC05 30 responsive screen wireframes, 10 components and test groups, preserved design and D22–D24; local prototype evidence separate')

    for prefix,count in [('E',18),('A',9),('M',9)]:
        assert re.findall(r'^\| W06-'+prefix+r'(\d{2}) \|',screens,re.M)==[f'{i:02}' for i in range(1,count+1)]
    for i in range(1,11):
        assert f'C06-{i:02}' in design and f'R06-{i:02}' in tests
    for term in ('AC06:','108/108','180/180','D17 default OFF','D21','D15 Hub vekili'):
        assert term in acceptance, term
    for i in range(1,25):
        assert re.search(r'\bD'+f'{i:02}'+r'\b',decisions), i
    print('PASS: AC06 first 36 screen groups, components and test trace; native and production acceptance remains open')

    for i in range(11,17):
        assert f'R06-{i:02}' in tests
    for name in ('DECISIONS.md','GLOBAL-CATALOG.md','UNIVERSAL-HUB-INTEGRATION.md','FINANCIAL-RULES.md','PRICING-ENGINE.md','DATA-ISOLATION.md','SCREEN-INVENTORY.md','PROJECT-MEMORY.md'):
        assert 'EKOSİSTEM-02' in (root/name).read_text(encoding='utf-8'), name
    for term in ('many-to-many','%8 + KDV','f8c96db97489ddc4803a58886624aa5b8fe52715'):
        assert term in decisions, term
    for term in ('57/57','18/18','108/108','180/180','345'):
        assert term in acceptance, term
    print('PASS: EKOSISTEM-02 and AC06 v2 evidence trace; runtime and final acceptance remain separate')

    import hashlib
    assert hashlib.sha256((root/'prototypes/session06/pazardayiz-v1.2.html').read_bytes()).hexdigest()=='5d4478a53ba9fe5124c36dbb6dc6a90579ee559904515abb6f11ff0ccd380540'
    print('PASS: exact tested HTML bytes; browser execution separate')
