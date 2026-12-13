"""AC06 isolated design fixture, not production authentication or finance."""
from pathlib import Path
import argparse
import hashlib
from playwright.sync_api import sync_playwright
root=Path(__file__).resolve().parents[1]
parser=argparse.ArgumentParser(description=__doc__)
parser.add_argument('html',nargs='?',type=Path,default=root/'prototypes/session06/pazardayiz-v1.2.html')
parser.add_argument('--browser-executable',help='Optional installed Chromium path for local verification; CI uses the pinned Playwright browser.')
args=parser.parse_args()
html_bytes=args.html.read_bytes()
html=html_bytes.decode('utf-8')
layout=states=0
checks=[]
def check(condition,name):
    assert condition,name
    checks.append(name)
with sync_playwright() as p:
    browser=p.chromium.launch(headless=True,**({'executable_path':args.browser_executable} if args.browser_executable else {}))
    print(f'Browser: Chromium {browser.version}; fixture: {args.html.name}')
    print(f'Fixture SHA256: {hashlib.sha256(html_bytes).hexdigest()}')
    page=browser.new_page(viewport={'width':1440,'height':1000})
    errors=[]
    requests=[]
    page.on('pageerror',lambda e:errors.append(str(e)))
    page.on('request',lambda r:requests.append(r.url) if r.url.startswith(('http:','https:')) else None)
    page.set_content(html)
    def go(area,i):
        page.evaluate('([a,i])=>{area=a;idx=i;viewState="normal";render()}',[area,i])
    def txt(sel):return page.locator(sel).inner_text()
    def select(sel,v):page.locator(sel).select_option(v)
    for area,n,widths in [('ERP',18,[768,1024,1440]),('Admin',9,[768,1024,1440]),('Mobil',9,[320,390,768])]:
        for i in range(n):
            for w in widths:
                page.set_viewport_size({'width':w,'height':1000 if area!='Mobil' else 844})
                go(area,i)
                a=page.evaluate("""()=>({width:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,h1:document.querySelectorAll('h1').length,main:document.querySelectorAll('main').length,ids:[...document.querySelectorAll('[id]')].map(x=>x.id),badLabels:[...document.querySelectorAll('label[for]')].filter(x=>!x.control).length})""")
                assert a['scroll']<=a['width']+1 and a['h1']==a['main']==1 and len(set(a['ids']))==len(a['ids']) and a['badLabels']==0,(area,i,w,a)
                layout+=1
            for state in ['loading','empty','error','offline','denied']:
                select('#state',state)
                assert page.locator('main table,main [data-mock],main #send,main #addCart').count()==0,(area,i,state)
                assert page.locator('main [role=status]').count()>=1 and page.locator('h1').count()==1
                states+=1
            go(area,i)
    page.set_viewport_size({'width':1440,'height':1000})
    page.locator('[data-area=ERP]').click()
    page.locator('#nav [data-idx="4"]').click()
    check(page.locator('#channelPrice').input_value()=='' and page.locator('#otherPrice').input_value()=='','blank independent manual prices')
    check(page.locator('#send').is_disabled(),'no send without price')
    page.locator('#channelPrice').fill('1000')
    check('919,67' in txt('#net') and '148,33' in txt('#profit'),'direct tariff net and economic profit separated')
    check('60,00' in txt('#deduction') and '12,00' in txt('#deduction') and '8,33' in txt('#deduction'),'three separate deductions')
    check('1.077,57' in txt('#target'),'same economic profit target integer cent')
    page.locator('#confirm').check()
    check(page.locator('#send').is_enabled(),'manual approval enables mock send')
    page.locator('#send').click()
    check('Hub çağrısı yapılmadı' in txt('#feedback') and page.locator('#send').is_disabled(),'mock send consumes approval')
    page.locator('#confirm').check()
    page.locator('#channelPrice').fill('1100')
    check(not page.locator('#confirm').is_checked() and page.locator('#send').is_disabled(),'price change invalidates approval')
    page.locator('#channelPrice').fill('1000')
    page.locator('#confirm').check()
    select('#tariffState','inherited')
    check(not page.locator('#confirm').is_checked() and page.locator('#send').is_disabled(),'tariff change invalidates approval')
    check('943,67' in txt('#net') and '168,33' in txt('#profit'),'inherited tariff amounts independent')
    for scenario in ['missing','stale','overcap','unauthorized','schema']:
        select('#tariffState',scenario)
        check(page.locator('#channelPrice').is_disabled() and page.locator('#send').is_disabled() and txt('#target')==txt('#net')==txt('#profit')=='—','fail closed '+scenario)
    select('#tariffState','direct')
    for value in ['0','-1','1e3','10.001','99999999','']:
        page.locator('#channelPrice').fill(value)
        check(page.locator('#send').is_disabled() and txt('#net')=='—','invalid price '+repr(value))
    page.locator('[data-area=Admin]').click()
    page.locator('#nav [data-idx="2"]').click()
    check('Salt okunur' in txt('main') and page.locator('main input,main [data-mock]').count()==0,'central category projection read only')
    page.locator('#nav [data-idx="4"]').click()
    check('T-10' in txt('main') and 'T-12' in txt('main') and page.locator('main input,main [data-mock]').count()==0,'tariff projection historical snapshot read only')
    for area,n in [('Admin',9),('Mobil',9)]:
        for i in range(n):
            go(area,i)
            t=txt('main').lower()
            check(not any(v in t for v in ['₺18.450','₺ 18.450','₺750','₺ 750','örnek müşteri a','örnek tedarikçi','₺ 9.500','₺ 24.000']),f'private ERP sample not rendered {area} {i}')
    go('ERP',3)
    check(page.locator('#profile option').count()==11,'11 profiles')
    select('#profile','Elektronik/beyaz eşya')
    check('IMEI' in txt('#profileFields'),'dynamic profile')
    go('ERP',9)
    check('1.300,00' in txt('#posTotal'),'POS initial total')
    page.locator('#barcode').fill('PZ-001')
    page.locator('#scan').click()
    check('2.300,00' in txt('#posTotal'),'POS scan updates basket')
    page.locator('#scan').click()
    check('tahsis sınırı dolu' in txt('#feedback'),'POS synthetic cap')
    page.locator('#posQty').fill('3')
    check(page.locator('#hold').is_disabled() and txt('#posTotal')=='—','POS over cap denied')
    page.locator('#posQty').fill('1')
    page.locator('#hold').click()
    check('gerçek stok veya mali kayıt yok' in txt('#feedback'),'POS hold mock')
    check(page.get_by_role('button',name='Kart',exact=True).is_disabled(),'POS unverified card disabled')
    go('ERP',11)
    check(page.locator('#returnPreview').is_disabled(),'return reason required')
    select('#returnReason','defect')
    page.locator('#returnQty').fill('2')
    check(page.locator('#returnPreview').is_disabled(),'return cap denied')
    page.locator('#returnQty').fill('1')
    page.locator('#returnPreview').click()
    check('stok ve ödeme değişmedi' in txt('#feedback'),'return draft does not restock or refund')
    go('ERP',17)
    check('D17 default OFF' in txt('main'),'D17 stays OFF')
    page.set_viewport_size({'width':390,'height':844})
    page.locator('[data-area=Mobil]').click()
    select('#pick','2')
    select('#offerSelect','B')
    check('1.040,00' in txt('#offerTotal'),'mobile chooses offer')
    page.locator('#addCart').click()
    select('#pick','4')
    check('1.040,00' in txt('#cartTotal'),'cart keeps selected seller and total')
    page.get_by_role('button',name='Ödeme adımına geç').click()
    check(page.get_by_role('button',name='Ödeme yap').is_disabled() and '1.040,00' in txt('main'),'payment fail closed')
    select('#pick','4')
    page.locator('#removeCart').click()
    check('Sepet boş' in txt('main') and page.get_by_role('button',name='Ödeme adımına geç').is_disabled(),'cart removal')
    assert not errors and not requests,(errors,requests)
    browser.close()
assert (layout,states,len(checks))==(108,180,57),(layout,states,len(checks))
for item in checks:print('PASS',item)
print(f'PASS AC06 {layout} layout + {states} states + {len(checks)} mock functional checks; zero page errors or HTTP requests; no production acceptance')
