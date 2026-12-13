"""Exercise AC06 v1.4 prototype flows in real Chromium; no production acceptance."""
import argparse
import hashlib
from collections import Counter
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

ROOT = Path(__file__).resolve().parents[1]
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('html', nargs='?', type=Path, default=ROOT / 'prototypes/session06/pazardayiz-v1.4.html')
parser.add_argument('--browser-executable', help='Optional installed Chromium path; CI uses pinned Playwright Chromium.')
parser.add_argument('--screenshots-dir', type=Path, help='Optional review images, not an acceptance prerequisite.')
args = parser.parse_args()
checks = []


def check(condition, group, name):
    assert condition, f'{group}: {name}'
    checks.append((group, name))
    print(f'PASS {group}: {name}', flush=True)


with sync_playwright() as playwright:
    browser = playwright.chromium.launch(headless=True, **({'executable_path': args.browser_executable} if args.browser_executable else {}))
    page = browser.new_page(viewport={'width': 1440, 'height': 1000})
    page.set_default_timeout(5000)
    errors, requests = [], []
    page.on('pageerror', lambda error: errors.append(str(error)))
    page.on('request', lambda request: requests.append(request.url) if request.url.startswith(('http:', 'https:')) else None)
    html_bytes = args.html.read_bytes()
    page.set_content(html_bytes.decode('utf-8'))
    print(f'Browser: Chromium {browser.version}; fixture: {args.html.name}', flush=True)
    print(f'Fixture SHA256: {hashlib.sha256(html_bytes).hexdigest()}', flush=True)

    def go(area, index):
        page.evaluate('([a,i])=>{area=a;idx=i;viewState="normal";render()}', [area, index])

    def text(selector):
        return page.locator(selector).inner_text()

    def select(selector, value):
        page.locator(selector).select_option(value)

    def shot(name):
        if args.screenshots_dir:
            args.screenshots_dir.mkdir(parents=True, exist_ok=True)
            page.screenshot(path=str(args.screenshots_dir / f'{name}.png'), full_page=True)

    # The original 36 screens run separately through all 345 unchanged baseline assertions.
    # Exercise the newly added controls at phone, tablet and desktop widths as well.
    for area, index in [('ERP', 0), ('ERP', 10), ('ERP', 16), ('Merkez', 0)]:
        for width in [320, 390, 768, 1024, 1440]:
            page.set_viewport_size({'width': width, 'height': 1000})
            go(area, index)
            dimensions = page.evaluate('''() => ({
                width: document.documentElement.clientWidth,
                scroll: document.documentElement.scrollWidth,
                h1: document.querySelectorAll('h1').length,
                main: document.querySelectorAll('main').length,
                ids: [...document.querySelectorAll('[id]')].map(node => node.id),
                badLabels: [...document.querySelectorAll('label[for]')].filter(node => !node.control).length
            })''')
            check(dimensions['scroll'] <= dimensions['width'] + 1 and dimensions['h1'] == dimensions['main'] == 1
                  and len(set(dimensions['ids'])) == len(dimensions['ids']) and dimensions['badLabels'] == 0,
                  'layout', f'{area}/{index} at {width}px: no root overflow; unique IDs; labels; one main and h1')
    page.set_viewport_size({'width': 1440, 'height': 1000})
    go('Merkez', 0)
    for state in ['loading', 'empty', 'error', 'offline', 'denied']:
        select('#state', state)
        check(page.locator('main table, main [data-mock], #categoryTransfer, #categoryApprove').count() == 0
              and page.locator('main [role=status]').count() >= 1, 'state', 'central ' + state + ' hides data and actions')

    go('ERP', 0)
    check(page.locator('#joinPath option').count() == 3 and page.locator('#joinPreview').is_disabled(),
          'participation', 'three paths; explicit consent required')
    owners = set()
    for path in ['erp', 'web', 'external']:
        select('#joinPath', path)
        check(not page.locator('#joinConsent').is_checked() and page.locator('#joinPreview').is_disabled(),
              'participation', path + ' resets consent')
        owners.add(page.locator('#stockOwner').input_value())
        check(page.locator('#stockOwner').get_attribute('readonly') is not None,
              'participation', path + ' has a read-only stock writer')
        page.locator('#joinConsent').check()
        page.locator('#joinPreview').click()
        check(bool(text('#joinResult').strip()) and page.locator('#joinPreview').is_disabled(),
              'participation', path + ' creates a rehearsal only and consumes approval')
    check(len(owners) == 3, 'participation', 'each path identifies its single stock writer')
    shot('participation')

    go('ERP', 10)
    check(page.locator('#deviceTest').is_disabled(), 'hardware', 'unpaired device cannot be tested')
    check(page.locator('#devicePair').is_disabled(), 'hardware', 'pairing requires consent')
    device_log = text('#deviceLog')
    page.locator('#devicePair').evaluate('node => {node.disabled=false;node.click()}')
    page.locator('#deviceTest').evaluate('node => {node.disabled=false;node.click()}')
    check(text('#deviceLog') == device_log and page.locator('#deviceUnpair').is_disabled(),
          'hardware', 'handlers reject forced enabled pairing and testing without source authority')
    for kind in ['scanner', 'scale', 'printer', 'fiscal', 'terminal']:
        select('#deviceKind', kind)
        check(page.locator('#devicePair').is_disabled() and page.locator('#deviceTest').is_disabled(),
              'hardware', kind + ' starts unpaired')
        select('#deviceScenario', 'ready')
        page.locator('#devicePairConsent').check()
        page.locator('#devicePair').click()
        check(page.locator('#deviceTest').is_enabled(), 'hardware', kind + ' pairing enables connection rehearsal')
        page.locator('#deviceTest').click()
        check(bool(text('#deviceResult').strip()), 'hardware', kind + ' produces a synthetic test result')
        select('#deviceScenario', 'offline')
        check(page.locator('#deviceTest').is_disabled(), 'hardware', kind + ' blocks disconnected device')
        select('#deviceScenario', 'ready')
        page.locator('#deviceUnpair').click()
        check(page.locator('#deviceTest').is_disabled() and not page.locator('#devicePairConsent').is_checked(),
              'hardware', kind + ' unpair revokes local consent')
        page.locator('#devicePairConsent').check()
        page.locator('#devicePair').click()
        select('#deviceScenario', 'denied')
        check(page.locator('#deviceTest').is_disabled() and page.locator('#deviceUnpair').is_disabled()
              and not page.locator('#devicePairConsent').is_checked(), 'hardware', kind + ' revocation removes pairing')
    for scenario in ['unknown', 'pending', 'confirmed']:
        select('#fiscalScenario', scenario)
        check(page.locator('#fiscalRetry').is_disabled(), 'fiscal', scenario + ' cannot retry before reconciliation')
        page.locator('#fiscalQuery').click()
        check(page.locator('#fiscalRetry').is_disabled() and page.locator('#fiscalLive').is_disabled(),
              'fiscal', scenario + ' query cannot enable real payment or duplicate retry')
        fiscal_result = text('#fiscalResult')
        page.locator('#fiscalRetry').evaluate('node => {node.disabled=false;node.click()}')
        check(text('#fiscalResult') == fiscal_result,
              'fiscal', scenario + ' handler rejects a forced enabled retry')
    select('#fiscalScenario', 'declined')
    check(page.locator('#fiscalRetry').is_disabled(), 'fiscal', 'decline needs explicit query before retry')
    page.locator('#fiscalQuery').click()
    check(page.locator('#fiscalRetry').is_enabled(), 'fiscal', 'definite synthetic decline enables one rehearsal retry')
    page.locator('#fiscalRetry').click()
    check(page.locator('#fiscalRetry').is_disabled() and page.locator('#fiscalLive').is_disabled(),
          'fiscal', 'retry consumed once; live processing remains closed')
    page.locator('#fiscalQuery').click()
    check(page.locator('#fiscalRetry').is_disabled(), 'fiscal', 'repeat query cannot reopen consumed transaction retry')
    shot('hardware-fiscal')

    go('Merkez', 0)
    local_presentation = text('#localPresentation')
    check(page.locator('#categoryAll').is_disabled() and page.locator('#categoryPreview').is_disabled(),
          'category', 'marketplace actor has no central selection authority')
    select('#centralRole', 'kodpazar')
    page.locator('#cat100').check()
    check('Seçili 3 / 11' in text('#categoryCounts'), 'category', 'parent selects its whole three-leaf subtree')
    page.locator('[data-expand="100"]').click()
    page.locator('#cat102').uncheck()
    check(page.locator('#cat100').evaluate('node => node.indeterminate') and 'Seçili 2 / 11' in text('#categoryCounts'),
          'category', 'excluding one leaf leaves a partially selected parent')
    page.locator('#categoryPreview').click()
    preview = text('#categoryPreviewResult')
    check('#101, #103' in preview and 'üst yol: #100' in preview and '#102' not in preview and '#200' not in preview,
          'category', 'preview includes only selected leaves and their structural ancestor')
    check(page.locator('#categoryTransfer').is_disabled(), 'category', 'preview alone is not approval')
    page.locator('#categoryApprove').check()
    page.locator('#categorySearch').fill('#101')
    check(page.locator('#categoryTransfer').is_enabled() and page.locator('#cat101').is_checked(),
          'category', 'search preserves the approved scope')
    page.locator('#cat101').uncheck()
    check(page.locator('#categoryTransfer').is_disabled() and not page.locator('#categoryApprove').is_checked(),
          'category', 'scope edit invalidates preview approval')
    page.locator('#categoryClear').click()
    page.locator('#categorySearch').fill('GÖMLEK')
    check(page.locator('#cat102').count() == 1 and page.locator('[data-category]').count() == 1,
          'category', 'Turkish case-insensitive name search')
    for query in ['#101x', '#0101', '#10']:
        page.locator('#categorySearch').fill(query)
        check(page.locator('[data-category]').count() == 0, 'category', 'strict exact numeric ID search ' + query)
    page.locator('#categorySearch').fill('#301')
    page.locator('#categoryAll').click()
    check('Seçili 11 / 11' in text('#categoryCounts'), 'category', 'select-all covers authorized data beyond filtered page')
    page.locator('#categorySearch').fill('')
    counts_before_page = text('#categoryCounts')
    page.locator('#categoryNext').click()
    check(text('#categoryCounts') == counts_before_page, 'category', 'pagination does not drop selection')
    page.locator('#categoryPrev').click()
    select('#categoryProfile', 'giyim')
    page.locator('#categoryProfileApply').click()
    page.locator('#categorySave').click()
    page.locator('#categoryClear').click()
    page.locator('#categoryLoad').click()
    check('Seçili 3 / 11' in text('#categoryCounts'), 'category', 'saved profile restores the explicit leaf set')
    select('#categoryTarget', 'kuyumcu')
    page.locator('#categoryLoad').click()
    check('uyuşmuyor' in text('#categoryProfileStatus') and 'Seçili 0 / 3' in text('#categoryCounts'),
          'category', 'saved profile cannot cross target boundaries')
    page.locator('#categorySearch').fill('#101')
    check(page.locator('[data-category]').count() == 0, 'category', 'other target cannot see unassigned subtree')
    page.locator('#categoryAll').click()
    check('Seçili 3 / 3' in text('#categoryCounts'), 'category', 'other target select-all is restricted to its scope')
    select('#categoryTarget', 'pazardayiz')
    select('#categoryProfile', 'giyim')
    page.locator('#categoryProfileApply').click()
    for scenario in ['stale', 'conflict', 'missing', 'offline', 'unauthorized']:
        select('#categoryScenario', scenario)
        if scenario != 'unauthorized':
            page.locator('#categoryPreview').click()
        check(page.locator('#categoryTransfer').is_disabled() and page.locator('#categoryApprove').is_disabled(),
              'category', scenario + ' blocks transfer approval')
    select('#categoryScenario', 'ready')
    page.locator('#categorySave').click()
    page.locator('#categoryPreview').click()
    page.locator('#categoryApprove').check()
    page.locator('#categoryAdvanceVersion').click()
    check('Seçili 3 / 12' in text('#categoryCounts') and page.locator('#categoryTransfer').is_disabled(),
          'category', 'catalog revision adds a leaf without auto-selecting or carrying approval')
    page.locator('#categorySearch').fill('#104')
    check(not page.locator('#cat104').is_checked(), 'category', 'new child requires explicit selection')
    page.locator('#categoryLoad').click()
    check('uyuşmuyor' in text('#categoryProfileStatus'), 'category', 'saved profile cannot silently adopt a new version')
    select('#categoryProfile', 'elektronik')
    page.locator('#categoryProfileApply').click()
    select('#categoryScenario', 'partial')
    page.locator('#categoryPreview').click()
    page.locator('#categoryApprove').check()
    page.locator('#categoryTransfer').click()
    check('1/3' in text('#categoryProgress') and page.locator('#categoryRetry').is_enabled(),
          'category', 'partial transfer reports progress and offers same-job continuation')
    check(page.locator('#categoryHistory li').count() == 1, 'category', 'partial operation has one history record')
    page.locator('#categoryRetry').click()
    check('3/3' in text('#categoryProgress') and page.locator('#categoryRetry').is_disabled()
          and page.locator('#categoryHistory li').count() == 1,
          'category', 'resume finishes the same operation without duplicate history')
    page.locator('#categoryPreview').click()
    page.locator('#categoryApprove').check()
    page.locator('#categoryTransfer').click()
    check('ikinci kayıt' in text('#categoryProgress') and page.locator('#categoryHistory li').count() == 1,
          'category', 'replaying a completed scope remains idempotent')
    history = text('#categoryHistory')
    page.locator('#categoryCancel').click()
    check(text('#categoryHistory') == history and text('#localPresentation') == local_presentation,
          'category', 'cancel preserves accepted history and local SEO/slug/menu presentation')
    page.locator('#categoryPreview').click()
    page.locator('#categoryApprove').check()
    select('#centralRole', 'pazardayiz')
    page.locator('#categoryTransfer').evaluate('node => {node.disabled=false;node.click()}')
    check(text('#categoryHistory') == history and not page.locator('#categoryApprove').is_checked(),
          'category', 'handler rejects forced enabled transfer after authority revocation')
    shot('central-category')

    def prepare_migration():
        go('ERP', 16)
        page.locator('#sourceProduct').fill('Synthetic source / 1.0')
        page.locator('#sourceAccess').check()
        page.locator('#migrationData').fill('source_id,product_name,quantity\nSRC-101,Örnek tişört,12\nSRC-102,Örnek çanta,4')

    go('ERP', 16)
    check(page.locator('#sourceMode option').count() == 4 and page.locator('#migrationAnalyze').is_disabled()
          and page.locator('#migrationConsent').is_disabled() and page.locator('#migrationRun').is_disabled(),
          'migration', 'four capabilities are distinguished; source authorization and preview required')
    prepare_migration()
    page.locator('#migrationAnalyze').click()
    check('Kaynak 2 · geçerli 2 · karantina 0' in text('#migrationPreview')
          and 'toplamı: 16 adet' in text('#migrationPreview') and page.locator('#migrationRun').is_disabled(),
          'migration', 'preview reconciles all source rows and quantities before approval')
    page.locator('#migrationConsent').check()
    page.locator('#migrationRun').click()
    check('stok yazımı 0' in text('#migrationResult') and page.locator('#migrationRun').is_disabled(),
          'migration', 'approved dry-run consumes approval without a live write')
    page.locator('#migrationConsent').check()
    page.locator('#migrationRun').click()
    check('yinelenen kayıt' in text('#migrationResult'), 'migration', 'same dry-run is idempotent')
    select('#migrationGroup', 'history')
    page.locator('#migrationAnalyze').click()
    check('yeni sipariş / komisyon / stok düşümü 0' in text('#migrationPreview'),
          'migration', 'historical sales remain archive data without fresh orders or fees')
    shot('migration-preview')

    for selector, value in [('#sourceMode', 'api_once'), ('#sourceMode', 'api_sync'), ('#sourceMode', 'db'),
                            ('#migrationTarget', 'cloud'), ('#sourceTenant', 'other')]:
        prepare_migration()
        select(selector, value)
        check(page.locator('#migrationAnalyze').is_disabled() and page.locator('#migrationRun').is_disabled(),
              'migration', selector + '/' + value + ' fails closed')
        page.locator('#migrationAnalyze').evaluate('node => {node.disabled=false;node.click()}')
        check(page.locator('#migrationPreview table').count() == 0 and page.locator('#migrationConsent').is_disabled(),
              'migration', selector + '/' + value + ' handler rejects forced enabled analysis')

    for selector, value in [('#migrationCurrency', 'USD'), ('#migrationUnit', 'kg'), ('#migrationGroup', 'history'),
                            ('#mapQuantity', 'product_name'), ('#sourceMode', 'api_sync'),
                            ('#migrationTarget', 'cloud'), ('#sourceTenant', 'other')]:
        prepare_migration()
        page.locator('#migrationAnalyze').click()
        page.locator('#migrationConsent').check()
        select(selector, value)
        check(page.locator('#migrationRun').is_disabled() and not page.locator('#migrationConsent').is_checked(),
              'migration', selector + ' edit invalidates reviewed scope')
    for selector, value in [('#sourceProduct', 'Synthetic source / 2.0'),
                            ('#migrationData', 'source_id,product_name,quantity\nSRC-101,Changed,99')]:
        prepare_migration()
        page.locator('#migrationAnalyze').click()
        page.locator('#migrationConsent').check()
        page.locator(selector).fill(value)
        check(page.locator('#migrationRun').is_disabled() and not page.locator('#migrationConsent').is_checked(),
              'migration', selector + ' edit invalidates reviewed content')
    prepare_migration()
    page.locator('#migrationAnalyze').click()
    page.locator('#migrationConsent').check()
    page.locator('#sourceAccess').uncheck()
    page.locator('#migrationRun').evaluate('node => {node.disabled=false;node.click()}')
    check(not text('#migrationResult').strip(), 'migration', 'source consent revocation is enforced inside dry-run handler')

    prepare_migration()
    page.locator('#mappingSave').click()
    select('#mapQuantity', 'product_name')
    page.locator('#mappingLoad').click()
    check(page.locator('#mapQuantity').input_value() == 'quantity' and page.locator('#migrationRun').is_disabled(),
          'mapping', 'compatible saved mapping restores fields but never approval')
    page.locator('#sourceProduct').fill('Synthetic source / 2.0')
    select('#mapQuantity', 'product_name')
    page.locator('#mappingLoad').click()
    check(page.locator('#mapQuantity').input_value() == 'product_name' and 'uygulanmadı' in text('#mappingStatus'),
          'mapping', 'saved mapping rejects a source/version mismatch')
    prepare_migration()
    select('#mapQuantity', 'product_name')
    page.locator('#migrationAnalyze').click()
    check('Üç farklı' in text('#migrationPreview') and page.locator('#migrationConsent').is_disabled(),
          'mapping', 'two target fields cannot silently share the same source field')
    page.locator('#mapQuantity').select_option('')
    page.locator('#migrationAnalyze').click()
    check(page.locator('#migrationConsent').is_disabled(), 'mapping', 'missing required field blocks preview acceptance')

    invalid_rows = {
        'negative quantity': 'SRC-1,Safe,-1',
        'scientific quantity': 'SRC-1,Safe,1e3',
        'NaN quantity': 'SRC-1,Safe,NaN',
        'quantity over cap': 'SRC-1,Safe,1000001',
        'fractional indivisible unit': 'SRC-1,Safe,0.375',
        'missing product name': 'SRC-1,,1',
        'wrong column count': 'SRC-1,Safe,1,extra',
        'duplicate identity': 'SRC-1,Safe,1\nSRC-1,Another,2',
        'formula equals': 'SRC-1,=1+1,1',
        'formula plus': 'SRC-1,+1+1,1',
        'formula minus': 'SRC-1,-1+2,1',
        'formula at': 'SRC-1,@SUM(1),1',
        'HTML script': 'SRC-1,<img src=x onerror=alert(1)>,1',
        'oversized field': 'SRC-1,' + 'x' * 251 + ',1',
    }
    for name, rows in invalid_rows.items():
        prepare_migration()
        page.locator('#migrationData').fill('source_id,product_name,quantity\n' + rows)
        page.locator('#migrationAnalyze').click()
        check('karantina 1' in text('#migrationPreview') and page.locator('#migrationConsent').is_disabled()
              and page.locator('#migrationRun').is_disabled(), 'migration-negative', name + ' quarantined')
        if name == 'HTML script':
            check(page.locator('#migrationPreview img, #migrationPreview script').count() == 0,
                  'migration-negative', 'untrusted preview never becomes executable markup')
    prepare_migration()
    page.locator('#migrationData').fill('source_id,product_name,quantity\nSRC-1,Safe,1\n,,\nSRC-2,Safe,2')
    page.locator('#migrationAnalyze').click()
    check('Kaynak 3 · geçerli 2 · karantina 1' in text('#migrationPreview'),
          'migration-negative', 'empty record is counted and quarantined instead of silently dropped')
    malformed = {
        'duplicate headers': 'source_id,product_name,quantity,quantity\nSRC-1,Safe,1,1',
        'empty header': 'source_id,,quantity\nSRC-1,Safe,1',
        'unclosed quote': 'source_id,product_name,quantity\nSRC-1,"Safe,1',
        'invalid quote suffix': 'source_id,product_name,quantity\nSRC-1,"Safe"x,1',
        'empty file': '',
        'over 100 records': 'source_id,product_name,quantity\n' + '\n'.join(f'SRC-{i},Safe,1' for i in range(101)),
        'over 32 KiB UTF-8': 'source_id,product_name,quantity\nSRC-1,' + 'ü' * 17000 + ',1',
    }
    for header in ['password', 'token', 'cvv', 'api_key', 'access_key', 'card_number']:
        malformed['secret header ' + header] = f'source_id,product_name,quantity,{header}\nSRC-1,Safe,1,SYNTHETIC'
    for name, data in malformed.items():
        prepare_migration()
        page.locator('#migrationData').fill(data)
        page.locator('#migrationAnalyze').click()
        check(page.locator('#migrationConsent').is_disabled() and page.locator('#migrationRun').is_disabled()
              and page.locator('#migrationPreview table').count() == 0,
              'migration-negative', name + ' rejected before any accepted rows')

    prepare_migration()
    page.locator('#migrationData').fill('source_id,product_name,quantity\r\nSRC-1,"Quoted, name",1\r\nSRC-2,"Name ""quoted""",2')
    page.locator('#migrationAnalyze').click()
    check('Kaynak 2 · geçerli 2 · karantina 0' in text('#migrationPreview')
          and 'Quoted, name' in text('#migrationPreview') and 'Name "quoted"' in text('#migrationPreview'),
          'migration', 'CSV quoted delimiters, escaped quotes and CRLF are parsed correctly')
    select('#migrationUnit', 'kg')
    page.locator('#migrationData').fill('source_id,product_name,quantity\nSRC-1,Weight A,0.375\nSRC-2,Weight B,1.625')
    page.locator('#migrationAnalyze').click()
    check('toplamı: 2 kg' in text('#migrationPreview') and page.locator('#migrationConsent').is_enabled(),
          'migration', 'three-decimal weights reconcile without a floating-point sum artifact')

    prepare_migration()
    page.locator('#migrationFile').set_input_files({'name': 'synthetic.csv', 'mimeType': 'text/csv',
                                                   'buffer': b'source_id,product_name,quantity\nFILE-1,File row,7'})
    expect(page.locator('#migrationData')).to_have_value('source_id,product_name,quantity\nFILE-1,File row,7')
    page.locator('#migrationAnalyze').click()
    check('FILE-1' in text('#migrationPreview') and 'toplamı: 7 adet' in text('#migrationPreview'),
          'migration-file', 'selected UTF-8 file is actually read and reconciled locally')
    for name, data in [('rejected.xml', b'<xml/>'), ('too-large.csv', b'x' * 32769), ('bad-utf8.csv', b'\xff\xfe\xff')]:
        page.locator('#migrationFile').set_input_files({'name': name, 'mimeType': 'text/csv', 'buffer': data})
        if name == 'bad-utf8.csv':
            expect(page.locator('#mappingStatus')).to_contain_text('UTF-8 CSV okunamadı')
        check(page.locator('#migrationData').input_value() == '' and page.locator('#migrationConsent').is_disabled()
              and page.locator('#migrationRun').is_disabled(), 'migration-file', name + ' clears stale preview and remains rejected')

    prepare_migration()
    marker = 'ERP-PRIVATE-LOCAL-ONLY-9'
    page.locator('#migrationData').fill('source_id,product_name,quantity\nPRIVATE-1,' + marker + ',1')
    page.locator('#migrationAnalyze').click()
    check(marker in text('#migrationPreview'), 'privacy', 'private source fixture is visible only in its local ERP preview')
    for area, total in [('Admin', 9), ('Mobil', 9), ('Merkez', 1)]:
        for index in range(total):
            go(area, index)
            check(marker not in text('body'), 'privacy', f'local source marker never renders in {area}/{index}')

    check(not errors, 'runtime', 'zero JavaScript page errors: ' + repr(errors))
    check(not requests, 'runtime', 'zero HTTP(S) requests: ' + repr(requests))
    browser.close()

counts = Counter(group for group, _ in checks)
print('PASS AC06 v1.4 extension:', ', '.join(f'{group}={number}' for group, number in sorted(counts.items())))
print(f'PASS {len(checks)} additional checks; synthetic prototype only; real provider/device/legal acceptance stays open')
