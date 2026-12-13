# Performans kabul planı

Durum: 01/80 hazırlık şartname taslağı — 2026-12-12. Uygulama ve dış kabul yapılmadı.

08'de ölçülebilir eşik ve kapasite varsayımları belirlenir: katalog boyutu, eşzamanlı arama/checkout, P95/P99 API, worker gecikmesi, masaüstü grid ve boot, offline reconnect, mobil web vitals. 76 yük testi: gerçekçi hacim, son stok yarışı, hot SKU, slow provider, retry storm, tenant fairness, DB locks/indexes. Kaynak kullanımı ve hata oranı raporlanır. Ölçülmemiş SLA, rakam veya sunucu kapasitesi iddiası yok. Cache tenant/role scoped; arama gecikse de checkout stok ve fiyat otoritesi doğrudan DB.

05/80 tasarım hedefi: SSR ve ölçümlenebilir Core Web Vitals (LCP ≤2.5s, INP ≤200ms, CLS ≤0.1 p75 hedef; 08 kapasite/ölçüm teyidi), responsive image srcset/width/height, ekran altı lazy load, üstteki ana görsel önceliği, font swap, düşük JS ve cache scope. Ürün/teklif otoritesi checkout'ta; stale fiyat/stok uyarısı. 05 yerel mock düzen testi gerçek ağ/performans kanıtı değil; 25–36/72/73/76 ölçülür.
