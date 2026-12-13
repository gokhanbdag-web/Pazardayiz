"""AC06 v1.5 browser evidence for synthetic domain flows, not production acceptance."""
import argparse
import base64
from collections import Counter
import hashlib
from importlib.metadata import version
import json
import os
from pathlib import Path
import re
import subprocess
import traceback

from playwright.sync_api import expect, sync_playwright


ROOT = Path(__file__).resolve().parents[1]
SCREEN_GROUPS = [('ERP', 'E', 18, [768, 1024, 1440]),
                 ('Admin', 'A', 9, [768, 1024, 1440]),
                 ('Mobil', 'M', 9, [320, 390, 768])]
ALTERNATIVE_STATES = ['loading', 'empty', 'error', 'offline', 'denied']

# Fixed synthetic inputs and expected outcomes are maintained independently of
# the implementation's Prototype06.specs metadata. No real customer data.
CASES = {'E01': {'valid': {'companyType': 'limited',
                   'company': 'Örnek işletme',
                   'representative': 'Örnek temsilci',
                   'contact': 'verified',
                   'documents': 'complete',
                   'terms': True,
                   'scope': 'own'},
         'invalid': [{'name': 'missing communication verification',
                      'values': {'contact': 'pending'},
                      'field': 'contact',
                      'error': 'iletişim doğrulaması'},
                     {'name': 'foreign tenant admission',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme'},
                     {'name': 'missing document set',
                      'values': {'documents': 'missing'},
                      'field': 'documents',
                      'error': 'belge seti'}],
         'expected': ['Başvuru inceleme taslağı hazır',
                      'İnceleme bekliyor; cihaz/lisans etkin değil',
                      'Kapalı; fiyat veya yayın yaptırımı uygulanmadı']},
 'E02': {'valid': {'branch': 'central', 'warehouse': 'central', 'period': 'week'},
         'invalid': [{'name': 'foreign branch',
                      'values': {'branch': 'foreign'},
                      'field': 'branch',
                      'error': 'görüntüleme yetkisi'},
                     {'name': 'branch warehouse mismatch',
                      'values': {'warehouse': 'second'},
                      'field': 'warehouse',
                      'error': 'seçilen şubeye'}],
         'expected': ['Yetkili yerel çalışma özeti',
                      '8 örnek SKU',
                      '3 örnek kayıt',
                      'Özel işletme bilgileri yalnız ERP alanında']},
 'E03': {'valid': {'sku': 'PZ-NEW-01',
                   'name': 'Örnek yeni ürün',
                   'identity': 'approved',
                   'action': 'offer',
                   'scope': 'own'},
         'invalid': [{'name': 'unverified canonical identity',
                      'values': {'identity': 'review'},
                      'field': 'identity',
                      'error': 'doğrulanmış merkezi varyant'},
                     {'name': 'duplicate local sku',
                      'values': {'sku': 'PZ-001'},
                      'field': 'sku',
                      'error': 'zaten var'},
                     {'name': 'cross tenant catalog',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme'}],
         'expected': ['Teklif hazırlık taslağı hazır', 'PZ-NEW-01', 'V-103', 'Gerçek yayın yapılmadı']},
 'E04': {'valid': {'sku': 'PZ-PROFILE-01', 'attribute': 'LOT-101', 'detail': '2027-01-31', 'scope': 'own'},
         'invalid': [{'name': 'invalid expiry format',
                      'values': {'detail': 'soon'},
                      'field': 'detail',
                      'error': 'ISO tarih'},
                     {'name': 'empty tracking identity',
                      'values': {'attribute': ''},
                      'field': 'attribute',
                      'error': 'gereklidir'},
                     {'name': 'cross tenant product',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme'},
                     {'name': 'calendar-impossible expiry date',
                      'values': {'detail': '2027-02-31'},
                      'error': 'tarih',
                      'field': 'detail'}],
         'expected': ['Sektörel ürün taslağı hazır',
                      'LOT-101',
                      '2027-01-31',
                      'Boş ve satıcının manuel onayına bağlı']},
 'E05': {'setup': {'#channelPrice': '1000'},
         'valid': {'channel': 'pazardayiz', 'outcome': 'timeout'},
         'invalid': [{'name': 'missing external tariff',
                      'values': {'channel': 'external'},
                      'field': 'channel',
                      'error': 'tarifesi ve mapping'},
                     {'name': 'revoked channel authorization',
                      'values': {'outcome': 'denied'},
                      'field': 'outcome',
                      'error': 'yetkisi iptal'}],
         'expected': ['Belirsiz sonuç için mutabakat taslağı',
                      '1.000,00',
                      'Aynı işlem kimliği ile durum sorgusu; kör tekrar yok']},
 'E06': {'valid': {'warehouse': 'central',
                   'sku': 'PZ-001',
                   'direction': 'out',
                   'quantity': '2',
                   'reference': 'MOV-DEMO-01'},
         'invalid': [{'name': 'allocated stock unavailable',
                      'values': {'quantity': '29'},
                      'field': 'quantity',
                      'error': 'satılabilir stoku aşıyor'},
                     {'name': 'cross tenant warehouse',
                      'values': {'warehouse': 'foreign'},
                      'field': 'warehouse',
                      'error': 'Başka işletmenin'},
                     {'name': 'fractional unit quantity',
                      'values': {'quantity': '1.5'},
                      'field': 'quantity',
                      'error': 'tam sayı'}],
         'expected': ['Stok hareketi taslağı hazır', '40 / 12', '26', '0; tek stok yazarı değişmedi'],
         'additional_previews': [{'values': {'direction': 'in'},
                                  'expected': ['30', '0; tek stok yazarı değişmedi']}]},
 'E07': {'valid': {'operation': 'transfer',
                   'source': 'central',
                   'target': 'second',
                   'quantity': '2',
                   'receipt': 'transit',
                   'reason': ''},
         'invalid': [{'name': 'same source target',
                      'values': {'target': 'central'},
                      'field': 'target',
                      'error': 'farklı olmalıdır'},
                     {'name': 'reserved stock transfer',
                      'values': {'quantity': '29'},
                      'field': 'quantity',
                      'error': 'serbest stok'},
                     {'name': 'count difference reason',
                      'values': {'operation': 'count', 'quantity': '39', 'reason': ''},
                      'field': 'reason',
                      'error': 'gerekçe zorunludur'}],
         'expected': ['Transfer taslağı hazır',
                      'central → second',
                      'Transit; hedefe stok eklenmez',
                      'Gerçek stok etkisi'],
         'additional_previews': [{'values': {'operation': 'count',
                                             'quantity': '39',
                                             'reason': 'Örnek sayımda bir adet eksik'},
                                  'expected': ['Sayım farkı taslağı hazır', '40 / 39', '-1']}]},
 'E08': {'valid': {'supplier': 'SUP-01',
                   'document': 'SA-104',
                   'quantity': '2',
                   'tracking': 'lot',
                   'trackingId': 'LOT-NEW-01',
                   'quality': 'ready'},
         'invalid': [{'name': 'over receipt',
                      'values': {'quantity': '7'},
                      'field': 'quantity',
                      'error': 'tam sayı'},
                     {'name': 'duplicate serial',
                      'values': {'quantity': '1', 'tracking': 'serial', 'trackingId': 'SN-USED-01'},
                      'field': 'trackingId',
                      'error': 'kullanılmış seri'}],
         'expected': ['Kısmi mal kabul taslağı', '10 / 4', '2 / 4', '0 / 0'],
         'additional_previews': [{'values': {'quality': 'quarantine'},
                                  'expected': ['Karantinalı mal kabul taslağı',
                                               'Karantina çözülmeden artmaz',
                                               '0 / 0']}]},
 'E09': {'valid': {'sku': 'PZ-002',
                   'tracking': 'serial',
                   'identity': 'SN-NEW-02',
                   'detail': 'adet',
                   'copies': '1'},
         'invalid': [{'name': 'used serial',
                      'values': {'identity': 'SN-USED-01'},
                      'field': 'identity',
                      'error': 'zaten kullanılıyor'},
                     {'name': 'invalid unit',
                      'values': {'tracking': 'unit', 'detail': 'unknown'},
                      'field': 'detail',
                      'error': 'Birim adet'},
                     {'name': 'zero labels',
                      'values': {'copies': '0'},
                      'field': 'copies',
                      'error': 'tam sayı'},
                     {'name': 'calendar-impossible lot expiry date',
                      'values': {'tracking': 'lot', 'detail': '2027-02-31'},
                      'error': 'tarih',
                      'field': 'detail'}],
         'expected': ['Ürün etiketi metin önizlemesi',
                      'SN-NEW-02',
                      'GTIN tek kimlik kanıtı değildir; yazıcı veya mali fiş üretilmedi']},
 'E10': {'valid': {'role': 'cashier',
                   'discount': '0',
                   'tender': 'cash',
                   'cash': '1300',
                   'card': '0',
                   'fiscal': 'pending'},
         'invalid': [{'name': 'unbalanced tender',
                      'values': {'cash': '1299'},
                      'field': 'cash',
                      'error': 'net sepet toplamıyla'},
                     {'name': 'unauthorized discount',
                      'values': {'discount': '1'},
                      'field': 'role',
                      'error': 'yönetici yetkisi'},
                     {'name': 'unknown fiscal result',
                      'values': {'fiscal': 'unknown'},
                      'field': 'fiscal',
                      'error': 'Belirsiz mali sonuç'}],
         'expected': ['Ödeme dağılımı taslağı hazır', '1.300,00', '0 TL — fiziksel satış', '0 / 0 / 0']},
 'E11': {'setup': {'#fiscalScenario': 'confirmed'},
         'setup_click': ['#fiscalQuery'],
         'valid': {'shift': 'close',
                   'opening': '500',
                   'cashSales': '1000',
                   'counted': '1500',
                   'reason': '',
                   'unresolved': 'none'},
         'invalid': [{'name': 'unresolved close',
                      'values': {'unresolved': 'unknown'},
                      'field': 'unresolved',
                      'error': 'vardiya kapanamaz'},
                     {'name': 'unexplained cash difference',
                      'values': {'counted': '1499'},
                      'field': 'reason',
                      'error': 'Kasa farkı'}],
         'expected': ['Vardiya kapanış mutabakat taslağı', '1.500,00', '0,00', 'Fark yok']},
 'E12': {'setup': {'#returnReason': 'defect'},
         'valid': {'original': 'FS-012', 'payment': 'confirmed', 'fiscal': 'linked', 'stock': 'damaged'},
         'invalid': [{'name': 'foreign original sale',
                      'values': {'original': 'FS-999'},
                      'field': 'original',
                      'error': 'orijinal FS-012'},
                     {'name': 'unknown original payment',
                      'values': {'payment': 'unknown'},
                      'field': 'payment',
                      'error': 'Belirsiz ödeme'},
                     {'name': 'missing fiscal reference',
                      'values': {'fiscal': 'missing'},
                      'field': 'fiscal',
                      'error': 'Orijinal mali referans'}],
         'expected': ['İade inceleme taslağı hazır',
                      '2 / 1 / 1',
                      'Karantina; satılabilir stoka eklenmez',
                      '0 / 0']},
 'E13': {'valid': {'customer': 'CUST-01',
                   'amount': '250',
                   'account': 'cash',
                   'reference': 'TAH-DEMO-01',
                   'scope': 'own'},
         'invalid': [{'name': 'over collection',
                      'values': {'amount': '1250.01'},
                      'field': 'amount',
                      'error': 'cari bakiyeyi aşamaz'},
                     {'name': 'private account cross tenant',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme'}],
         'expected': ['Cari tahsilat taslağı hazır', '1.250,00', '1.000,00', 'Yerel özel cari']},
 'E14': {'valid': {'supplier': 'SUP-01',
                   'amount': '500',
                   'due': '2026-12-31',
                   'document': 'SA-104',
                   'scope': 'own'},
         'invalid': [{'name': 'over payment',
                      'values': {'amount': '8500.01'},
                      'field': 'amount',
                      'error': 'borcunu aşamaz'},
                     {'name': 'missing purchase document',
                      'values': {'document': ''},
                      'field': 'document',
                      'error': 'gereklidir'}],
         'expected': ['Tedarikçi ödeme taslağı hazır',
                      '2026-12-31',
                      '8.500,00',
                      '8.000,00',
                      'Gerçek banka işlemi']},
 'E15': {'valid': {'debit': 'expense',
                   'credit': 'cash',
                   'debitAmount': '100',
                   'creditAmount': '100',
                   'reference': 'FIN-DEMO-01',
                   'scope': 'own'},
         'invalid': [{'name': 'unbalanced entries',
                      'values': {'creditAmount': '99.99'},
                      'field': 'creditAmount',
                      'error': 'kuruş düzeyinde eşit'},
                     {'name': 'same account sides',
                      'values': {'credit': 'expense'},
                      'field': 'credit',
                      'error': 'farklı olmalıdır'},
                     {'name': 'extra decimal precision',
                      'values': {'debitAmount': '100.001'},
                      'field': 'debitAmount',
                      'error': 'iki ondalıklı'}],
         'expected': ['Dengeli finans taslağı hazır',
                      '100,00',
                      '0,00 TL',
                      'yasal defter veya gerçek ledger kaydı değildir']},
 'E16': {'valid': {'role': 'owner', 'report': 'profit', 'branch': 'assigned', 'format': 'csv'},
         'invalid': [{'name': 'profit permission',
                      'values': {'role': 'cashier'},
                      'field': 'role',
                      'error': 'işletme sahibi yetkisi'},
                     {'name': 'foreign branch report',
                      'values': {'branch': 'foreign'},
                      'field': 'branch',
                      'error': 'Atanmamış şube'}],
         'expected': ['Yetkili rapor görünümü hazır', 'owner', 'profit', 'Yalnız yerel export taslağı']},
 'E17': {'valid': {'target': 'pazardayiz',
                   'capability': 'orders',
                   'permission': 'ready',
                   'status': 'unknown'},
         'invalid': [{'name': 'own target mismatch',
                      'values': {'target': 'kuyumcu'},
                      'field': 'target',
                      'error': 'başka kendi pazaryerine'},
                     {'name': 'revoked capability',
                      'values': {'permission': 'revoked'},
                      'field': 'permission',
                      'error': 'yetkisi geçerli değil'}],
         'expected': ['Yetkili bağlantı durum önizlemesi',
                      'pazardayiz / orders',
                      'Pazardayız ERP → KodPazar → yetkili hedef',
                      'Aynı referansla sorgu ve mutabakat; kör tekrar yok']},
 'E18': {'valid': {'operation': 'archive',
                   'network': 'offline',
                   'lease': 'expired',
                   'quantity': '1',
                   'consent': False},
         'invalid': [{'name': 'expired offline lease',
                      'values': {'operation': 'offline', 'lease': 'expired'},
                      'field': 'lease',
                      'error': 'Geçerli imzalı lease'},
                     {'name': 'unconsented remote support',
                      'values': {'operation': 'support', 'network': 'online', 'consent': False},
                      'field': 'consent',
                      'error': 'açık destek onayı'},
                     {'name': 'offline allocation exceeded',
                      'values': {'operation': 'offline', 'lease': 'valid', 'quantity': '6'},
                      'field': 'quantity',
                      'error': '5 adetle sınırlıdır'}],
         'expected': ['Bağımsız arşiv erişim planı',
                      'Gerekmez',
                      'Yerel salt okunur kayıt ve taşınabilir export',
                      'Kapalı; arşiv rehin tutulmaz'],
         'additional_previews': [{'values': {'operation': 'support',
                                             'network': 'online',
                                             'consent': True,
                                             'quantity': '10'},
                                  'expected': ['Süreli destek onay taslağı',
                                               '10 dakika',
                                               'kullanıcı iptal edebilir']},
                                 {'values': {'operation': 'offline', 'lease': 'valid', 'quantity': '5'},
                                  'expected': ['Offline tahsis inceleme taslağı',
                                               '5 / 5',
                                               'Mali cihaz ve ödeme izni ayrıca gerekir']}]},
 'A01': {'valid': {'target': 'pazardayiz', 'period': 'today', 'status': 'all'},
         'expected': ['2 online kayıt incelendi', '1.020,00 TL', 'Bekleyen ödeme'],
         'invalid': [{'name': 'another online target denied',
                      'values': {'target': 'other'},
                      'field': 'target',
                      'error': 'Yalnız Pazardayız hedefinin'}]},
 'A02': {'valid': {'scope': 'own',
                   'application': 'S-101',
                   'decision': 'review',
                   'evidence': True,
                   'reason': 'Örnek belgeler tek tek incelendi.'},
         'expected': ['S-101 · Yetkili inceleme taslağı',
                      'Etkinleştirilmedi',
                      'otomatik silme veya askı yok'],
         'invalid': [{'name': 'foreign application scope denied',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme veya müşterinin'},
                     {'name': 'review needs document evidence',
                      'values': {'evidence': False},
                      'field': 'evidence',
                      'error': 'Belge ve temsil kontrolü olmadan'},
                     {'name': 'empty justification denied',
                      'values': {'reason': ''},
                      'field': 'reason',
                      'error': 'Gerekçe: 10–160'},
                     {'name': 'appeal cannot be invented',
                      'values': {'decision': 'appeal'},
                      'field': 'application',
                      'error': 'kayıtlı itiraz yok'}]},
 'A03': {'read_only': True,
         'valid': {'target': 'pazardayiz', 'category': 'CAT-103', 'candidate': 'exact'},
         'expected': ['Salt okunur kategori ve aday görünümü',
                      'CAT-103',
                      'v12',
                      'satıcı yayın yetkisi ayrıca'],
         'invalid': [{'name': 'foreign projection target denied',
                      'values': {'target': 'other'},
                      'field': 'target',
                      'error': 'Yalnız Pazardayız hedefinin'}],
         'additional_previews': [{'values': {'category': 'CAT-205'},
                                  'expected': ['şema uyumu BEKLEMEDE', 'v11 · beklenen v12', 'BEKLEMEDE']},
                                 {'values': {'candidate': 'ambiguous'},
                                  'expected': ['BEKLEMEDE', 'yeni ürün veya yayın yetkisi oluşmaz']}]},
 'A04': {'valid': {'scope': 'own', 'order': 'O-1001', 'operation': 'shipment'},
         'expected': ['O-1001 · Gönderi inceleme taslağı', 'PK-1001', 'Stok / tahsilat etkisi', 'Yok'],
         'invalid': [{'name': 'foreign order scope denied',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme veya müşterinin'},
                     {'name': 'pending payment blocks shipment',
                      'values': {'order': 'O-1003'},
                      'field': 'operation',
                      'error': 'Ödeme sonucu kesinleşmedi'}]},
 'A05': {'read_only': True,
         'valid': {'target': 'pazardayiz', 'order': 'O-1001', 'view': 'comparison', 'quantity': '1'},
         'expected': ['O-1001 · değişmez T-10 incelemesi', 'T-10 · %5', '50,00 TL', '60,00 TL', 'KAPALI'],
         'invalid': [{'name': 'foreign settlement target denied',
                      'values': {'target': 'other'},
                      'field': 'target',
                      'error': 'Yalnız Pazardayız hedefinin'},
                     {'name': 'original line quantity cap retained',
                      'values': {'quantity': '2'},
                      'field': 'quantity',
                      'error': '1–1'}],
         'additional_previews': [{'values': {'view': 'refund'},
                                  'expected': ['Orijinal T-10 üzerinden 50,00 TL', 'T-10 · %5']}]},
 'A06': {'valid': {'scope': 'own',
                   'role': 'support',
                   'request': 'online',
                   'reason': 'Örnek atanmış talep incelendi.'},
         'expected': ['Atanmış talep için sınırlı inceleme taslağı',
                      'Yalnız atanmış online talep',
                      'KAPALI',
                      'Açılmadı'],
         'invalid': [{'name': 'foreign support scope denied',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme veya müşterinin'},
                     {'name': 'private business data inaccessible',
                      'values': {'request': 'private'},
                      'field': 'request',
                      'error': 'Özel işletme verisi platform destek'},
                     {'name': 'support cannot elevate technical role',
                      'values': {'request': 'health'},
                      'field': 'role',
                      'error': 'yetkili platform rolü gerekir'}]},
 'A07': {'valid': {'kind': 'discount',
                   'start': '2026-12-14',
                   'end': '2026-12-21',
                   'price': '900',
                   'history': True,
                   'sponsor': False,
                   'coupon': ''},
         'expected': ['Yayımlanmamış kampanya taslağı',
                      '900,00 TL',
                      'Sentetik 10 gün / 1.000,00 TL',
                      'Yayın / ücret'],
         'invalid': [{'name': 'no price history no discount claim',
                      'values': {'history': False},
                      'field': 'history',
                      'error': 'Geçmiş fiyat kanıtı yoksa'},
                     {'name': 'discount must be lower than reference',
                      'values': {'price': '1000'},
                      'field': 'price',
                      'error': 'referansından düşük olmalı'},
                     {'name': 'backwards campaign interval denied',
                      'values': {'end': '2026-12-13'},
                      'field': 'end',
                      'error': 'Bitiş tarihi başlangıçtan önce'},
                     {'name': 'sponsorship needs visible label',
                      'values': {'kind': 'sponsored', 'sponsor': False},
                      'field': 'sponsor',
                      'error': 'Sponsorlu içerik açıkça'},
                     {'name': 'coupon format enforced',
                      'values': {'kind': 'coupon', 'coupon': 'x'},
                      'field': 'coupon',
                      'error': 'Kupon kodu 4–12'}]},
 'A08': {'valid': {'title': 'Örnek ürün rehberi',
                   'slug': 'ornek-urun-rehberi',
                   'position': '2',
                   'visibility': 'public'},
         'expected': ['CMS / SEO taslak önizlemesi',
                      'https://pazardayiz.com.tr/sayfa/ornek-urun-rehberi',
                      'Kamu önizlemesi; gerçek yayın yok',
                      'Canlı gönderim yapılmadı'],
         'invalid': [{'name': 'HTML title denied',
                      'values': {'title': '<img src=x>'},
                      'field': 'title',
                      'error': 'Başlık: 3–80'},
                     {'name': 'reserved route denied',
                      'values': {'slug': 'admin'},
                      'field': 'slug',
                      'error': 'ayrılmış olmayan'},
                     {'name': 'invalid slug denied',
                      'values': {'slug': 'wrong path'},
                      'field': 'slug',
                      'error': 'ayrılmış olmayan'},
                     {'name': 'menu position bounded',
                      'values': {'position': '0'},
                      'field': 'position',
                      'error': '1–30'}],
         'additional_previews': [{'values': {'visibility': 'private'},
                                  'expected': ['noindex', 'Yayınlanmamış veya özel içerik']}]},
 'A09': {'valid': {'target': 'pazardayiz', 'job': 'JOB-UNKNOWN', 'operation': 'inspect'},
         'expected': ['Maskeli teknik durum incelemesi',
                      'JOB-UNKNOWN',
                      'Bilinmiyor — sorgu bekliyor',
                      'Gerçek görev yürütme',
                      'Yok'],
         'invalid': [{'name': 'foreign job target denied',
                      'values': {'target': 'other'},
                      'field': 'target',
                      'error': 'Yalnız Pazardayız hedefinin'},
                     {'name': 'unknown job cannot retry',
                      'values': {'operation': 'retry'},
                      'field': 'operation',
                      'error': 'Belirsiz veya tamamlanmış iş'},
                     {'name': 'completed job cannot retry',
                      'values': {'job': 'JOB-DONE', 'operation': 'retry'},
                      'field': 'operation',
                      'error': 'Belirsiz veya tamamlanmış iş'}]},
 'M01': {'valid': {'category': 'giyim', 'product': 'all'},
         'expected': ['1 kamu ürünü bulundu', 'V-103', 'Örnek pamuklu tişört', '1.000,00 TL'],
         'invalid': [{'name': 'unverified central product cannot be public',
                      'values': {'product': 'unverified'},
                      'field': 'product',
                      'error': 'Merkezi ürün kimliği doğrulanmadan'}],
         'additional_previews': [{'values': {'category': 'elektronik'},
                                  'expected': ['0 kamu ürünü bulundu', 'Eşleşen ürün yok']}]},
 'M02': {'valid': {'query': 'TİŞÖRT', 'category': 'all', 'minPrice': '0', 'maxPrice': '2000', 'sort': 'low'},
         'expected': ['1 filtrelenmiş sonuç', 'V-103', '1.000,00 TL'],
         'invalid': [{'name': 'reversed price range denied',
                      'values': {'minPrice': '1000', 'maxPrice': '999'},
                      'field': 'maxPrice',
                      'error': 'En yüksek fiyat en düşük'},
                     {'name': 'HTML search text denied',
                      'values': {'query': '<img src=x>'},
                      'field': 'query',
                      'error': 'En çok 80 karakter düz metinle'},
                     {'name': 'fractional cents denied',
                      'values': {'minPrice': '0.001'},
                      'field': 'minPrice',
                      'error': 'En çok iki ondalıklı'}],
         'additional_previews': [{'values': {'query': '',
                                             'minPrice': '0',
                                             'maxPrice': '',
                                             'category': 'all',
                                             'sort': 'low'},
                                  'expected': ['2 filtrelenmiş sonuç', 'V-204', 'V-103'],
                                  'row_order': ['V-204', 'V-103']}]},
 'M03': {'setup': {'#offerSelect': 'B'},
         'valid': {'variant': 'V-103', 'availability': 'current'},
         'expected': ['V-103 · Mağaza B teklif incelemesi', '1.020,00 TL', '20,00 TL', '1.040,00 TL'],
         'invalid': [{'name': 'unverified variant blocked',
                      'values': {'variant': 'unverified'},
                      'field': 'variant',
                      'error': 'Merkezi varyant kimliği doğrulanmadan'},
                     {'name': 'stale offer cannot be approved',
                      'values': {'availability': 'stale'},
                      'field': 'availability',
                      'error': 'Fiyat ve stok yeniden doğrulanmadan'},
                     {'name': 'out of stock cannot be approved',
                      'values': {'availability': 'out'},
                      'field': 'availability',
                      'error': 'Fiyat ve stok yeniden doğrulanmadan'}]},
 'M04': {'valid': {'product': 'V-204',
                   'operation': 'create',
                   'targetPrice': '100',
                   'channel': 'push',
                   'optIn': True},
         'expected': ['İzinli fiyat alarmı taslağı', 'V-204', '100,00 TL', 'Push', 'Yalnız bu ürün / kanal'],
         'invalid': [{'name': 'alarm consent defaults off',
                      'values': {'optIn': False},
                      'field': 'optIn',
                      'error': 'Fiyat alarmı için ayrı açık izin'},
                     {'name': 'positive alert threshold required',
                      'values': {'targetPrice': '0'},
                      'field': 'targetPrice',
                      'error': 'Geçerli bir tutar'},
                     {'name': 'fractional alert cents denied',
                      'values': {'targetPrice': '1.001'},
                      'field': 'targetPrice',
                      'error': 'En çok iki ondalıklı'}],
         'additional_previews': [{'values': {'operation': 'cancel', 'targetPrice': '', 'optIn': False},
                                  'expected': ['Fiyat alarmı kapatma taslağı', 'KAPALI', 'Yeni alarm yok']}]},
 'M05': {'setup_steps': [{'area': 'Mobil', 'index': 2},
                         {'select': '#offerSelect', 'value': 'B'},
                         {'click': '#addCart'},
                         {'area': 'Mobil', 'index': 4}],
         'valid': {'address': 'ADDR-SIM-1', 'stock': 'current', 'delivery': 'standard', 'disclosure': True},
         'expected': ['Seçili sepetin teslimat incelemesi',
                      'Mağaza B',
                      '1.020,00 TL',
                      '20,00 TL',
                      '1.040,00 TL',
                      'ADDR-SIM-1'],
         'invalid': [{'name': 'delivery address required',
                      'values': {'address': ''},
                      'field': 'address',
                      'error': 'bir teslimat adresi seçin'},
                     {'name': 'changed offer invalidates delivery',
                      'values': {'stock': 'changed'},
                      'field': 'stock',
                      'error': 'Eski veya çevrimdışı fiyat/stok'},
                     {'name': 'offline checkout denied',
                      'values': {'stock': 'offline'},
                      'field': 'stock',
                      'error': 'Eski veya çevrimdışı fiyat/stok'},
                     {'name': 'unverified shipping denied',
                      'values': {'delivery': 'unverified'},
                      'field': 'delivery',
                      'error': 'Teslimat maliyeti ve koşulu'},
                     {'name': 'delivery disclosure requires explicit review',
                      'values': {'disclosure': False},
                      'field': 'disclosure',
                      'error': 'Satıcı, toplam ve teslimat ön bilgisini'}]},
 'M06': {'setup_steps': [{'area': 'Mobil', 'index': 2},
                         {'select': '#offerSelect', 'value': 'B'},
                         {'click': '#addCart'},
                         {'area': 'Mobil', 'index': 5}],
         'valid': {'scope': 'own', 'operation': 'query', 'response': 'unknown'},
         'expected': ['PAY-SIM-01 · durum sorgusu',
                      'Bilinmiyor — sorgu ve mutabakat bekleniyor',
                      '1.040,00 TL',
                      'Yeni gerçek tahsilat',
                      '0'],
         'invalid': [{'name': 'foreign payment scope denied',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme veya müşterinin'},
                     {'name': 'unknown payment cannot retry',
                      'values': {'operation': 'retry'},
                      'field': 'operation',
                      'error': 'kesin ret sorgulanmadan'},
                     {'name': 'pending payment cannot retry',
                      'values': {'operation': 'retry', 'response': 'pending'},
                      'field': 'operation',
                      'error': 'kesin ret sorgulanmadan'},
                     {'name': 'completed payment cannot retry',
                      'values': {'operation': 'retry', 'response': 'confirmed'},
                      'field': 'operation',
                      'error': 'kesin ret sorgulanmadan'},
                     {'name': 'selected decline alone is not a query',
                      'values': {'operation': 'retry', 'response': 'declined'},
                      'field': 'operation',
                      'error': 'kesin ret sorgulanmadan'}]},
 'M07': {'valid': {'scope': 'own', 'order': 'O-1001', 'view': 'timeline'},
         'expected': ['O-1001 · kendi sipariş görünümü',
                      'PK-1001 · kargoda',
                      'teslim kanıtı bekleniyor',
                      'Sağlayıcı faturası doğrulanmadı'],
         'invalid': [{'name': 'another customer scope denied',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme veya müşterinin'},
                     {'name': 'another customer order denied',
                      'values': {'order': 'OTHER-1009'},
                      'field': 'order',
                      'error': 'Sipariş bu müşterinin örnek kapsamına'}]},
 'M08': {'valid': {'scope': 'own',
                   'order': 'O-1002',
                   'operation': 'return',
                   'quantity': '1',
                   'reason': 'defect',
                   'message': 'Örnek üründe dikiş kusuru gözlendi.'},
         'expected': ['O-1002 · orijinal satıra bağlı iade taslağı',
                      'LINE-1002 / V-103',
                      '2 / 1',
                      'Kusur / ayıplı mal',
                      'Stok / ödeme etkisi',
                      '0'],
         'invalid': [{'name': 'foreign return scope denied',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme veya müşterinin'},
                     {'name': 'foreign original order denied',
                      'values': {'order': 'OTHER-1009'},
                      'field': 'order',
                      'error': 'Orijinal sipariş bu müşterinin'},
                     {'name': 'remaining original quantity bounded',
                      'values': {'quantity': '2'},
                      'field': 'quantity',
                      'error': '1–1'},
                     {'name': 'return reason required',
                      'values': {'reason': ''},
                      'field': 'reason',
                      'error': 'Talebin gerekçe türünü'},
                     {'name': 'other subject needs support route',
                      'values': {'reason': 'other'},
                      'field': 'reason',
                      'error': 'İade için cayma veya kusur'}],
         'replay_error': 'Orijinal satırda kalan miktar zaten bir taslakta'},
 'M09': {'valid': {'scope': 'own',
                   'operation': 'preferences',
                   'marketing': False,
                   'push': False,
                   'addressTitle': '',
                   'city': '',
                   'district': '',
                   'addressLine': '',
                   'request': 'access'},
         'expected': ['Bildirim ve gizlilik tercihleri',
                      'Ticari ileti',
                      'Push',
                      'KAPALI',
                      'Yalnız bu müşterinin tercihleri'],
         'invalid': [{'name': 'another customer profile denied',
                      'values': {'scope': 'other'},
                      'field': 'scope',
                      'error': 'Başka işletme veya müşterinin'},
                     {'name': 'address needs a title',
                      'values': {'operation': 'address'},
                      'field': 'addressTitle',
                      'error': 'Adres adı: 2–40'},
                     {'name': 'address needs a valid city',
                      'values': {'operation': 'address',
                                 'addressTitle': 'Örnek ev',
                                 'district': 'Örnek ilçe',
                                 'addressLine': 'Örnek sokak numara bir'},
                      'field': 'city',
                      'error': 'geçerli bir il seçin'}],
         'additional_previews': [{'values': {'operation': 'request', 'request': 'deletion'},
                                  'expected': ['Veri hakkı başvurusu taslağı',
                                               'Silme değerlendirmesi',
                                               'İnceleme bekleyen örnek',
                                               'Yasal saklama']}]}}


def digest(data):
    return hashlib.sha256(data).hexdigest()


def git(*args):
    return subprocess.check_output(['git', *args], cwd=ROOT, text=True).strip()


def source_context(html_path, html_bytes):
    head = git('rev-parse', 'HEAD')
    expected = os.environ.get('PZ_EXPECTED_HEAD')
    if expected:
        assert re.fullmatch(r'[0-9a-f]{40}', expected), 'Invalid expected source head'
        assert head == expected, (head, expected)
        assert not git('diff', '--name-only', 'HEAD'), 'Tracked source differs from expected head'
        assert git('ls-files', '--error-unmatch', str(html_path.resolve().relative_to(ROOT))), 'Fixture must be tracked'
    return {
        'source_head': head,
        'expected_head': expected,
        'tracked_tree_dirty': bool(git('diff', '--name-only', 'HEAD')),
        'repository': os.environ.get('GITHUB_REPOSITORY'),
        'run_id': os.environ.get('GITHUB_RUN_ID'),
        'run_attempt': os.environ.get('GITHUB_RUN_ATTEMPT'),
        'event': os.environ.get('GITHUB_EVENT_NAME', 'local'),
        'event_sha': os.environ.get('GITHUB_SHA'),
        'fixture': html_path.name,
        'fixture_sha256': digest(html_bytes),
        'playwright': version('playwright'),
        'exact_head_ci_claim': bool(expected and os.environ.get('GITHUB_ACTIONS') == 'true'),
    }


def color_rgb(value):
    numbers = re.findall(r'[\d.]+', value)
    assert len(numbers) in (3, 4), value
    return [float(n) for n in numbers[:3]]


def contrast_ratio(first, second):
    def luminance(color):
        channels = [v / 255 for v in color_rgb(color)]
        linear = [v / 12.92 if v <= 0.04045 else ((v + 0.055) / 1.055) ** 2.4 for v in channels]
        return sum(v * weight for v, weight in zip(linear, [0.2126, 0.7152, 0.0722]))
    a, b = sorted([luminance(first), luminance(second)])
    return (b + 0.05) / (a + 0.05)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('html', nargs='?', type=Path, default=ROOT / 'prototypes/session06/pazardayiz-v1.5.html')
    parser.add_argument('--browser-executable', help='Optional local Chromium; CI uses pinned Playwright Chromium.')
    parser.add_argument('--evidence-dir', type=Path, help='Write source-bound JSON and actual browser screenshots.')
    args = parser.parse_args()
    html_bytes = args.html.read_bytes()
    source = source_context(args.html, html_bytes)
    expected_ids = [f'{prefix}{i:02}' for _, prefix, count, _ in SCREEN_GROUPS for i in range(1, count + 1)]
    assert sorted(CASES) == sorted(expected_ids), 'Independent input/expectation fixtures must cover all 36 screens'
    checks, layout_rows, state_rows, domain_rows, preview_rows, accessibility_rows = [], [], [], [], [], []
    errors, requests, console_errors = [], [], []
    browser_version = None
    complete = False
    failure = None
    if args.evidence_dir:
        args.evidence_dir.mkdir(parents=True, exist_ok=True)
        assert not any(args.evidence_dir.iterdir()), 'Use an empty evidence directory; stale images cannot be accepted'

    def check(condition, group, name):
        assert condition, f'{group}: {name}'
        checks.append({'group': group, 'name': name})
        print(f'PASS {group}: {name}', flush=True)

    def save_json(name, data):
        if args.evidence_dir:
            (args.evidence_dir / name).write_text(json.dumps(data, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')

    def capture(page, name):
        if args.evidence_dir:
            page.screenshot(path=str(args.evidence_dir / name), full_page=True, animations='disabled')

    try:
        with sync_playwright() as playwright:
            browser = playwright.chromium.launch(headless=True, **({'executable_path': args.browser_executable} if args.browser_executable else {}))
            browser_version = browser.version
            context = browser.new_context(viewport={'width': 1440, 'height': 1000}, reduced_motion='reduce')
            context.on('weberror', lambda error: errors.append(str(error.error)))
            context.on('request', lambda request: requests.append(request.url) if request.url.startswith(('http:', 'https:')) else None)
            context.on('console', lambda message: console_errors.append(message.text) if message.type == 'error' else None)
            page = context.new_page()
            page.set_default_timeout(5000)
            page.set_content(html_bytes.decode('utf-8'))
            print(f'Browser: Chromium {browser_version}; fixture: {args.html.name}', flush=True)
            print(f'Fixture SHA256: {source["fixture_sha256"]}', flush=True)
            print(f'Source head: {source["source_head"]}; expected: {source["expected_head"]}; event: {source["event"]}', flush=True)

            def go(area, index):
                page.locator(f'[data-area="{area}"]').first.click()
                if page.locator('#pick').is_visible():
                    page.locator('#pick').select_option(str(index))
                else:
                    page.locator(f'#nav [data-idx="{index}"]').click()

            def text(selector):
                return page.locator(selector).inner_text()

            def set_controls(values):
                for selector, value in values.items():
                    locator = page.locator(selector)
                    tag = locator.evaluate('node => node.tagName.toLowerCase()')
                    if tag == 'select':
                        locator.select_option(str(value))
                    elif locator.get_attribute('type') == 'checkbox':
                        locator.set_checked(bool(value))
                    else:
                        locator.fill(str(value))

            def fill(values):
                set_controls({'#flow-' + key: value for key, value in values.items()})

            def prepare(case):
                for step in case.get('setup_steps', []):
                    if 'area' in step:
                        go(step['area'], step['index'])
                    elif 'select' in step:
                        set_controls({step['select']: step['value']})
                    elif 'click' in step:
                        page.locator(step['click']).click()
                    else:
                        raise AssertionError('Unknown explicit UI setup step: ' + repr(step))
                set_controls(case.get('setup', {}))
                for selector in case.get('setup_click', []):
                    page.locator(selector).click()
                fill(case['valid'])

            font_status = page.evaluate('''async () => {
                await document.fonts.ready;
                const loaded = await document.fonts.load('400 16px Manrope');
                return {faces: [...document.fonts].map(font => ({family:font.family,status:font.status,weight:font.weight})),
                        loaded: loaded.length,
                        body: getComputedStyle(document.body).fontFamily,
                        embedded: [...document.styleSheets].flatMap(sheet => [...sheet.cssRules]).filter(rule => rule.type === CSSRule.FONT_FACE_RULE).map(rule => rule.cssText)};
            }''')
            check(font_status['loaded'] > 0 and any('Manrope' in item['family'] and item['status'] == 'loaded' for item in font_status['faces'])
                  and 'Manrope' in font_status['body'] and any('data:' in rule for rule in font_status['embedded']),
                  'font', 'real embedded Manrope FontFace is loaded and selected by the rendered body')
            font_status['embedded'] = [{'sha256': digest(base64.b64decode(match.group(1))),
                                        'bytes': len(base64.b64decode(match.group(1)))}
                                       for rule in font_status['embedded']
                                       for match in re.finditer(r'data:[^;,]+;base64,([A-Za-z0-9+/=]+)', rule)]
            check(bool(font_status['embedded']), 'font', 'loaded embedded font bytes have an independently recorded SHA256')
            save_json('font-evidence.json', {'source': source, 'browser': browser_version, 'font_status': font_status})
            page.keyboard.press('Tab')
            check(page.locator('.skip').evaluate('node => document.activeElement === node && node.getBoundingClientRect().top >= 0'),
                  'keyboard', 'first Tab exposes the skip link')
            page.keyboard.press('Enter')
            check(page.evaluate('document.activeElement.id') == 'main', 'keyboard', 'skip-link Enter moves focus to main')
            page.locator('[data-area="Admin"]').click()
            check(page.evaluate('document.activeElement.id') == 'main', 'route-focus', 'area change moves focus to main')
            page.locator('#nav [data-idx="1"]').click()
            check(page.evaluate('document.activeElement.id') == 'main', 'route-focus', 'sidebar route change moves focus to main')
            page.locator('#state').focus()
            page.locator('#state').select_option('error')
            check(page.evaluate('document.activeElement.id') == 'state', 'route-focus', 'alternative-state selection retains control focus')
            page.locator('[data-reset]').click()
            check(page.evaluate('document.activeElement.id') == 'main', 'route-focus', 'reset action restores main focus')
            page.set_viewport_size({'width': 390, 'height': 844})
            page.locator('[data-area="Mobil"]').click()
            page.locator('#pick').focus()
            page.locator('#pick').select_option('4')
            check(page.evaluate('document.activeElement.id') == 'pick', 'route-focus', 'mobile screen selection retains picker focus')
            page.locator('.phonebar [data-idx="0"]').click()
            check(page.evaluate('document.activeElement.id') == 'main', 'route-focus', 'mobile navigation moves focus to main')
            go('Mobil', 8)
            fill({'scope': 'other'})
            page.locator('#flowPreview').click()
            invalid_view = page.locator('#flow-scope').evaluate('''node => {
                const rect=node.getBoundingClientRect();return {active:document.activeElement===node,top:rect.top,bottom:rect.bottom,viewport:innerHeight};
            }''')
            check(invalid_view['active'] and invalid_view['top'] >= 0 and invalid_view['bottom'] <= invalid_view['viewport'],
                  'validation-a11y', 'mobile validation scrolls the invalid field into view instead of focusing an offscreen control')

            for area, prefix, count, widths in SCREEN_GROUPS:
                for index in range(count):
                    screen = f'{prefix}{index + 1:02}'
                    for width in widths:
                        page.set_viewport_size({'width': width, 'height': 844 if area == 'Mobil' else 1000})
                        go(area, index)
                        metrics = page.evaluate('''() => ({width:document.documentElement.clientWidth,scroll:document.documentElement.scrollWidth,
                            h1:document.querySelectorAll('h1').length,main:document.querySelectorAll('main').length,
                            ids:[...document.querySelectorAll('[id]')].map(node=>node.id),
                            orphanLabels:[...document.querySelectorAll('label[for]')].filter(node=>!node.control).map(node=>node.htmlFor),
                            unnamedFields:[...document.querySelectorAll('main input:not([type=hidden]),main select,main textarea')].filter(node=>!node.labels?.length&&!node.getAttribute('aria-label')&&!node.getAttribute('aria-labelledby')).map(node=>node.id),
                            title:document.querySelector('h1').textContent,
                            flow:document.querySelectorAll('#flowForm').length})''')
                        check(metrics['scroll'] <= metrics['width'] + 1 and metrics['h1'] == metrics['main'] == metrics['flow'] == 1
                              and len(set(metrics['ids'])) == len(metrics['ids']) and not metrics['orphanLabels'] and not metrics['unnamedFields'],
                              'layout', f'{screen} at {width}px: contained layout, unique labels/IDs and a domain form')
                        name = f'{screen}-{width}-normal.png'
                        capture(page, name)
                        layout_rows.append({'screen': screen, 'area': area, 'width': width, 'image': name, 'metrics': metrics})
                    for state in ALTERNATIVE_STATES:
                        page.locator('#state').select_option(state)
                        check(page.locator('main table,#flowForm,#flowApply,#flowConfirm,main [data-mock]').count() == 0
                              and page.locator('main [role=status]').count() >= 1
                              and page.locator('main').get_attribute('aria-busy') == str(state == 'loading').lower(),
                              'state', f'{screen}/{state}: domain data and write controls absent')
                        name = f'{screen}-{widths[-1]}-{state}.png'
                        capture(page, name)
                        state_rows.append({'screen': screen, 'area': area, 'width': widths[-1], 'state': state, 'image': name})

            assert len(layout_rows) == 108 and len(state_rows) == 180
            save_json('normal-layout.json', {'source': source, 'browser': browser_version, 'rows': layout_rows})
            save_json('alternative-states.json', {'source': source, 'browser': browser_version, 'rows': state_rows})

            for area, prefix, count, widths in SCREEN_GROUPS:
                for index in range(count):
                    screen = f'{prefix}{index + 1:02}'
                    page.set_viewport_size({'width': 320, 'height': 844})
                    go(area, index)
                    check(page.evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1'),
                          'reflow', screen + ' remains within 320 CSS pixels')
                    page.set_viewport_size({'width': 1440, 'height': 1000})
                    case = CASES[screen]
                    prepare(case)
                    readonly = case.get('read_only', False)
                    if readonly:
                        check(page.locator('main input,#flowConfirm,#flowApply').count() == 0,
                              'readonly', screen + ' projection adds no input or apply authority')
                    else:
                        check(page.locator('#flowApply').is_disabled() and not page.locator('#flowConfirm').is_checked(),
                              'consent', screen + ' starts without preview approval')
                        page.locator('#flowApply').evaluate('node => {node.disabled=false;node.click()}')
                        check(page.locator('#flowHistory li').count() == 0,
                              'guard', screen + ' forced enabled apply cannot bypass preview')
                    # Keyboard activation and visible keyboard focus are tested
                    # on the actual control rather than by calling engine APIs.
                    page.keyboard.press('Tab')
                    page.locator('#flowPreview').focus()
                    focus = page.locator('#flowPreview').evaluate('''node => {
                        const c=getComputedStyle(node);return {style:c.outlineStyle,width:parseFloat(c.outlineWidth),color:c.outlineColor};
                    }''')
                    check(focus['style'] != 'none' and focus['width'] >= 2,
                          'keyboard', screen + ' preview has a visible keyboard focus outline')
                    page.keyboard.press('Enter')
                    preview_width = widths[0]
                    page.set_viewport_size({'width': preview_width, 'height': 844 if area == 'Mobil' else 1000})
                    check(all(fragment in text('#flowResult') for fragment in case['expected'])
                          and page.evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1'),
                          'domain', screen + ' valid fixture produces its domain-specific preview')
                    preview_name = f'{screen}-{preview_width}-preview.png'
                    capture(page, preview_name)
                    preview_rows.append({'screen': screen, 'area': area, 'width': preview_width, 'image': preview_name,
                                         'expected': case['expected']})
                    page.set_viewport_size({'width': 1440, 'height': 1000})
                    visual = page.evaluate('''() => {
                        function background(node) {
                            for(let p=node;p;p=p.parentElement){const c=getComputedStyle(p).backgroundColor;
                                if(c !== 'rgba(0, 0, 0, 0)' && c !== 'transparent')return c;}
                            return 'rgb(255, 255, 255)';
                        }
                        function visible(node){return !!(node.offsetWidth||node.offsetHeight||node.getClientRects().length);}
                        const text=[...document.querySelectorAll('main h1,.top .muted,#flowForm h2,#flowForm label,#flowForm button:not(:disabled),#flowResult')]
                            .filter(visible).map(node=>{const c=getComputedStyle(node);return {id:node.id||node.tagName,
                                foreground:c.color,background:background(node),size:parseFloat(c.fontSize),weight:parseFloat(c.fontWeight)};});
                        const borders=[...document.querySelectorAll('#flowForm input:not([type=checkbox]):not([type=radio]):not([type=hidden]):not(:disabled),#flowForm select:not(:disabled),#flowForm textarea:not(:disabled)')]
                            .filter(visible).map(node=>({id:node.id,color:getComputedStyle(node).borderTopColor,background:background(node)}));
                        const buttons=[...document.querySelectorAll('#flowForm button:not(:disabled)')].filter(visible)
                            .map(node=>({id:node.id,width:node.getBoundingClientRect().width,height:node.getBoundingClientRect().height}));
                        return {text,borders,buttons};
                    }''')
                    for item in visual['text']:
                        item['ratio'] = contrast_ratio(item['foreground'], item['background'])
                        item['minimum'] = 3 if item['size'] >= 24 or item['size'] >= 18.66 and item['weight'] >= 700 else 4.5
                    for item in visual['borders']:
                        item['ratio'] = contrast_ratio(item['color'], item['background'])
                    check(all(item['ratio'] >= item['minimum'] for item in visual['text'])
                          and all(item['ratio'] >= 3 for item in visual['borders']),
                          'contrast', screen + ' active text and editable-field boundaries meet measured contrast thresholds')
                    check(all(item['width'] >= 44 and item['height'] >= 44 for item in visual['buttons']),
                          'target-size', screen + ' enabled domain action buttons have at least 44px targets')
                    for negative in case['invalid']:
                        prepare(case)
                        fill(negative['values'])
                        page.locator('#flowPreview').click()
                        check(negative['error'] in text('#flowResult') and (readonly or page.locator('#flowApply').is_disabled()),
                              'domain-negative', screen + ': ' + negative['name'])
                        field = page.locator('#flow-' + negative['field'])
                        describedby = field.get_attribute('aria-describedby')
                        check(field.get_attribute('aria-invalid') == 'true' and bool(describedby)
                              and page.evaluate('document.activeElement.id') == 'flow-' + negative['field']
                              and any(page.locator('#' + item).count() and page.locator('#' + item).is_visible() for item in describedby.split()),
                              'validation-a11y', screen + ': error is associated with and focused on ' + negative['field'])
                    for alternative in case.get('additional_previews', []):
                        prepare(case)
                        fill(alternative['values'])
                        page.locator('#flowPreview').click()
                        result_text = text('#flowResult')
                        check(all(fragment in result_text for fragment in alternative['expected']),
                              'domain-branch', screen + ': ' + ', '.join(alternative['values']))
                        if 'row_order' in alternative:
                            positions = [result_text.index(fragment) for fragment in alternative['row_order']]
                            check(positions == sorted(positions) and len(set(positions)) == len(positions),
                                  'domain-order', screen + ' filtered results follow the requested order')
                    prepare(case)
                    page.locator('#flowPreview').click()
                    if not readonly:
                        check(page.locator('#flowApply').is_disabled() and page.locator('#flowConfirm').is_enabled(),
                              'consent', screen + ' preview requires a separate explicit approval')
                        page.locator('#flowConfirm').focus()
                        page.keyboard.press('Space')
                        check(page.locator('#flowApply').is_enabled(), 'consent', screen + ' keyboard approval permits the synthetic action')
                        fill(case['invalid'][0]['values'])
                        check(not page.locator('#flowConfirm').is_checked() and page.locator('#flowApply').is_disabled(),
                              'consent', screen + ' changing reviewed fields revokes approval')
                        prepare(case)
                        page.locator('#flowPreview').click()
                        page.locator('#flowConfirm').check()
                        page.locator('#flowApply').evaluate('node => {window.__staleFlowApply=node}')
                        go(area, (index + 1) % count)
                        page.evaluate('() => {window.__staleFlowApply.disabled=false;window.__staleFlowApply.click()}')
                        go(area, index)
                        check(page.locator('#flowHistory li').count() == 0 and not page.locator('#flowConfirm').is_checked(),
                              'stale-context', screen + ' detached prior-route action cannot apply after navigation')
                        prepare(case)
                        page.locator('#flowPreview').click()
                        page.locator('#flowConfirm').check()
                        page.locator('#flowApply').focus()
                        page.keyboard.press('Enter')
                        check(page.locator('#flowHistory li').count() == 1 and page.locator('#flowApply').is_disabled(),
                              'domain', screen + ' action records exactly one synthetic history entry')
                        page.locator('#flowApply').evaluate('node => {node.disabled=false;node.click()}')
                        check(page.locator('#flowHistory li').count() == 1,
                              'replay', screen + ' forced repeated apply cannot duplicate history')
                        page.locator('#flowPreview').click()
                        if case.get('replay_error'):
                            check(case['replay_error'] in text('#flowResult') and page.locator('#flowApply').is_disabled()
                                  and page.locator('#flowHistory li').count() == 1,
                                  'replay', screen + ' consumed domain scope rejects a second preview and history entry')
                        else:
                            page.locator('#flowConfirm').check()
                            page.locator('#flowApply').click()
                            check(page.locator('#flowHistory li').count() == 1,
                                  'replay', screen + ' explicitly approved duplicate scope remains a single history entry')
                    domain_rows.append({'screen': screen, 'read_only': readonly, 'preview_expectations': case['expected'],
                                        'negative_cases': [entry['name'] for entry in case['invalid']],
                                        'synthetic_history_entries': page.locator('#flowHistory li').count() if not readonly else 0})
                    accessibility_rows.append({'screen': screen, 'keyboard_focus': focus, '320px_reflow': True,
                                               'measured_text_and_control_contrast': visual})

            # All eleven sector profiles have independent typed positive and
            # negative fixtures; a count of options alone is insufficient.
            sector_cases = [
                ('Market/bakkal', 'LOT-101', '2027-01-31', 'detail', '2027-02-31'),
                ('Giyim', 'M', 'Lacivert', 'attribute', ''),
                ('Ayakkabı', '42', 'EU', 'attribute', '51'),
                ('Elektronik/beyaz eşya', 'SN-DEMO-102', 'GAR-01', 'attribute', 'SN-USED-01'),
                ('Mobilya/ev', '120', 'Randevulu teslimat', 'attribute', '0'),
                ('Hırdavat/yapı', '12', 'adet', 'attribute', '1e3'),
                ('Kozmetik', 'LOT-K01', '2027-03-31', 'detail', '2027-02-31'),
                ('Otomotiv yedek parça', 'OEM-DEMO-01', 'Örnek model / motor', 'detail', ''),
                ('Kırtasiye/kitap', '9789750000000', '1', 'attribute', '978975000000'),
                ('Evcil hayvan/temizlik', '500', 'LOT-E01', 'attribute', '-1'),
                ('Toptan dağıtım', '24', '30', 'detail', '366'),
            ]
            go('ERP', 3)
            for profile, attribute, detail, invalid_field, invalid_value in sector_cases:
                page.locator('#profile').select_option(profile)
                fill({'sku': 'PZ-SECTOR-01', 'attribute': attribute, 'detail': detail, 'scope': 'own'})
                page.locator('#flowPreview').click()
                check(profile in text('#flowResult') and attribute in text('#flowResult')
                      and detail in text('#flowResult') and page.locator('#flowConfirm').is_enabled(),
                      'sector', profile + ' renders a valid typed sector preview')
                fill({invalid_field: invalid_value})
                page.locator('#flowPreview').click()
                check(page.locator('#flow-' + invalid_field).get_attribute('aria-invalid') == 'true'
                      and page.locator('#flowApply').is_disabled(),
                      'sector-negative', profile + ' rejects its invalid tracking or unit value')

            for area, index, selector, value in [
                ('ERP', 0, '#joinPath', 'web'), ('ERP', 3, '#profile', 'Giyim'),
                ('ERP', 4, '#channelPrice', '1100'), ('ERP', 9, '#posQty', '2'),
                ('ERP', 10, '#deviceScenario', 'offline'), ('ERP', 11, '#returnReason', 'other'),
                ('ERP', 16, '#sourceProduct', 'Changed synthetic source / 2.0'),
            ]:
                go(area, index)
                screen = f'E{index + 1:02}'
                prepare(CASES[screen])
                page.locator('#flowPreview').click()
                page.locator('#flowConfirm').check()
                set_controls({selector: value})
                check(not page.locator('#flowConfirm').is_checked() and page.locator('#flowApply').is_disabled(),
                      'external-context', screen + ' existing control ' + selector + ' revokes the domain approval')

            for state in ['offline', 'denied']:
                go('ERP', 14)
                prepare(CASES['E15'])
                fill({'reference': 'STATE-CHANGE-UNAPPLIED-' + state})
                page.locator('#flowPreview').click()
                page.locator('#flowConfirm').check()
                before = page.locator('#flowHistory li').count()
                page.locator('#flowApply').evaluate('node => {window.__stateStaleApply=node}')
                page.locator('#state').select_option(state)
                page.evaluate('() => {window.__stateStaleApply.disabled=false;window.__stateStaleApply.click()}')
                page.locator('#state').select_option('normal')
                check(page.locator('#flowHistory li').count() == before and not page.locator('#flowConfirm').is_checked(),
                      'stale-context', state + ' transition rejects the detached previously approved action')

            for scenario in ['unqueried', 'unknown', 'pending']:
                go('ERP', 10)
                fill(CASES['E11']['valid'])
                if scenario != 'unqueried':
                    set_controls({'#fiscalScenario': scenario})
                    page.locator('#fiscalQuery').click()
                page.locator('#flowPreview').click()
                check('vardiya kapanamaz' in text('#flowResult')
                      and page.locator('#flow-unresolved').get_attribute('aria-invalid') == 'true'
                      and page.locator('#flowApply').is_disabled(),
                      'fiscal-context', scenario + ' actual query status cannot be overridden by the close-form claim')

            for cancellation in ['cancel', 'source-change', 'navigation']:
                go('ERP', 16)
                page.evaluate('''() => {
                    window.__heldUpload=document.querySelector('#migrationFile').onchange({target:{files:[{
                        size:70,name:'late.csv',arrayBuffer:()=>new Promise(resolve=>window.__releaseCsv=resolve)
                    }]}});
                }''')
                if cancellation == 'cancel':
                    page.locator('#migrationCancel').click()
                elif cancellation == 'source-change':
                    page.locator('#sourceTenant').select_option('other')
                else:
                    go('ERP', 15)
                page.evaluate('''async () => {
                    window.__releaseCsv(new TextEncoder().encode('source_id,product_name,quantity\\nLATE-1,Late source,1').buffer);
                    await window.__heldUpload;
                }''')
                if cancellation == 'navigation':
                    safe = page.locator('#migrationData').count() == 0 and 'Personel' in text('h1')
                else:
                    safe = page.locator('#migrationData').input_value() == '' and page.locator('#migrationConsent').is_disabled()
                    if cancellation == 'cancel':
                        safe = safe and 'Önizleme iptal edildi' in text('#migrationResult')
                    else:
                        safe = safe and page.locator('#migrationAnalyze').is_disabled()
                check(safe, 'async-source', cancellation + ' prevents a delayed file read from reviving the old source preview')

            def apply_current_preview():
                page.locator('#flowPreview').click()
                page.locator('#flowConfirm').check()
                page.locator('#flowApply').click()

            go('Admin', 8)
            fill({'target': 'pazardayiz', 'job': 'JOB-FAILED', 'operation': 'retry'})
            apply_current_preview()
            history = page.locator('#flowHistory li').count()
            check('Aynı kimliğe bağlı tekrar planı' in text('#flowResult') and history == 2,
                  'job-state', 'a definitely failed job gets one synthetic retry plan')
            fill({'operation': 'inspect'})
            apply_current_preview()
            fill({'operation': 'retry'})
            page.locator('#flowPreview').click()
            check('tekrar planı zaten var' in text('#flowResult') and page.locator('#flowApply').is_disabled()
                  and page.locator('#flowHistory li').count() == history + 1,
                  'job-state', 'inspection cannot reset a consumed job retry plan')

            prepare(CASES['M06'])
            fill({'response': 'declined'})
            apply_current_preview()
            check('Kesin ret örneği' in text('#flowResult'), 'payment-state', 'a definite decline is explicitly queried and recorded')
            go('Mobil', 2)
            set_controls({'#offerSelect': 'A'})
            page.locator('#addCart').click()
            go('Mobil', 5)
            fill({'scope': 'own', 'operation': 'retry', 'response': 'declined'})
            page.locator('#flowPreview').click()
            check('kesin ret sorgulanmadan' in text('#flowResult') and page.locator('#flowApply').is_disabled(),
                  'payment-state', 'a different seller/basket cannot reuse the prior decline inquiry')
            prepare(CASES['M06'])
            fill({'operation': 'retry', 'response': 'declined'})
            apply_current_preview()
            history = page.locator('#flowHistory li').count()
            check('tek tekrar planı' in text('#flowResult') and page.get_by_role('button', name='Ödeme yap', exact=True).is_disabled(),
                  'payment-state', 'one same-scope synthetic retry plan never enables real payment')
            fill({'operation': 'query', 'response': 'declined'})
            apply_current_preview()
            fill({'operation': 'retry', 'response': 'declined'})
            page.locator('#flowPreview').click()
            check('tekrar planı tüketildi' in text('#flowResult') and page.locator('#flowApply').is_disabled()
                  and page.locator('#flowHistory li').count() == history,
                  'payment-state', 'repeated decline inquiry cannot reset the consumed payment retry')

            go('Mobil', 7)
            fill(CASES['M08']['valid'])
            fill({'reason': 'withdrawal', 'message': 'Farklı gerekçeyle ikinci örnek talep'})
            page.locator('#flowPreview').click()
            check('kalan miktar zaten bir taslakta' in text('#flowResult') and page.locator('#flowApply').is_disabled()
                  and page.locator('#flowHistory li').count() == 1,
                  'return-state', 'a changed reason cannot bypass the cumulative remaining original quantity')

            go('Mobil', 3)
            check(not page.locator('#flow-optIn').is_checked(), 'privacy', 'new price-alarm consent defaults off')
            go('Mobil', 8)
            check(not page.locator('#flow-marketing').is_checked() and not page.locator('#flow-push').is_checked(),
                  'privacy', 'optional marketing and push preferences default off')

            marker = 'ERP-PRIVATE-V15-LOCAL-ONLY'
            go('ERP', 14)
            prepare(CASES['E15'])
            fill({'reference': marker + ' <img src=x onerror=alert(1)>'})
            page.locator('#flowPreview').click()
            check(marker in text('#flowResult') and '<img' in text('#flowResult')
                  and page.locator('#flowResult img,#flowResult script').count() == 0,
                  'privacy', 'private ERP text is rendered as escaped text, never executable markup')
            for area, count in [('Admin', 9), ('Mobil', 9), ('Merkez', 1)]:
                for index in range(count):
                    go(area, index)
                    check(marker not in text('body'), 'privacy', f'private ERP marker does not render in {area}/{index}')

            go('ERP', 17)
            page.locator('#state').select_option('offline')
            page.locator('#offlineArchive').click()
            check('Ağ, Hub, yeni üyelik veya ödeme gerekmez' in text('#offlineArchiveResult'),
                  'archive', 'offline archive access preview remains independent of Hub, membership and payment')

            for area in ['ERP', 'Admin']:
                go(area, 1 if area == 'ERP' else 0)
                summary = page.get_by_text('İşlem eğilimini tablo olarak incele', exact=True)
                summary.focus()
                page.keyboard.press('Space')
                chart_rows = page.locator('details[open] tbody tr').all_inner_texts()
                check(len(chart_rows) == 7 and all(str(value) in row for value, row in zip([40, 67, 52, 90, 72, 85, 100], chart_rows)),
                      'chart-a11y', area + ' trend has a keyboard-accessible equivalent data table')

            check(not errors, 'runtime', 'zero JavaScript errors across all browser-context pages: ' + repr(errors))
            check(not requests, 'runtime', 'zero HTTP(S) requests: ' + repr(requests))
            check(not console_errors, 'runtime', 'zero browser console errors: ' + repr(console_errors))
            check(len(context.pages) == 1, 'runtime', 'no unexpected auxiliary pages')
            browser.close()
        complete = True
    except Exception:
        failure = traceback.format_exc()
    finally:
        save_json('normal-layout.json', {'source': source, 'browser': browser_version, 'rows': layout_rows})
        save_json('alternative-states.json', {'source': source, 'browser': browser_version, 'rows': state_rows})
        save_json('domain-results.json', {'source': source, 'browser': browser_version, 'rows': domain_rows})
        save_json('domain-previews.json', {'source': source, 'browser': browser_version, 'rows': preview_rows})
        save_json('accessibility-results.json', {'source': source, 'browser': browser_version, 'rows': accessibility_rows,
                                              'full_wcag_or_native_acceptance': False})
        counts = Counter(item['group'] for item in checks)
        save_json('checks.json', {'source': source, 'browser': browser_version, 'complete': complete,
                                 'checks': checks, 'groups': dict(sorted(counts.items())), 'total': len(checks),
                                 'javascript_errors': errors, 'http_https_requests': requests,
                                 'console_errors': console_errors, 'failure': failure,
                                 'production_acceptance': False})
        if args.evidence_dir:
            files = [{'name': path.name, 'bytes': path.stat().st_size, 'sha256': digest(path.read_bytes())}
                     for path in sorted(args.evidence_dir.iterdir()) if path.is_file()]
            save_json('evidence-manifest.json', {'schema_version': 1, 'source': source, 'browser': browser_version,
                                               'complete': complete, 'normal_images': len(layout_rows),
                                               'alternative_state_images': len(state_rows),
                                               'domain_preview_images': len(preview_rows),
                                               'domain_screens': len(domain_rows), 'files': files,
                                               'manual_visual_acceptance': False, 'production_acceptance': False})
    if failure:
        raise AssertionError(failure)
    print('PASS AC06 v1.5: ' + ', '.join(f'{group}={count}' for group, count in sorted(counts.items())), flush=True)
    print(f'PASS {len(checks)} additional checks; synthetic HTML prototype only; full WCAG/native/provider/device/legal acceptance remains separate', flush=True)


if __name__ == '__main__':
    main()
