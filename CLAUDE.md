# MÜMDER

## Model ve rol dağılımı
- Ana oturum (Opus) orkestratördür: analiz, mimari, planlama (writing-plans), görev bölme, inceleme, kabul ve commit. Uygulama kodunu kendisi YAZMAZ. İstisnalar: docs/ belgeleri ve tek satırlık düzeltmeler.
- Kod Sonnet alt ajanlarında yazılır:
  - Backend → laravel-implementer
  - Blade, Tailwind, Alpine → frontend-implementer
  - İnceleme → spec-reviewer
- superpowers'ın subagent-driven-development akışında uygulayıcı olarak bu ajanları kullan, genel amaçlı ajan açma.
- Delege edilen her görevin tanımında şunlar olsun: amaç · SPEC/revizyon madde referansı · dokunulacak dosyalar · dokunulmayacak dosyalar · kabul kriterleri · çalıştırılacak testler.
- Görevler tek oturumda bitebilecek büyüklükte olsun. Aynı dosyalara dokunan görevler paralel çalışmaz; birbirinden bağımsız görevler paralel çalışabilir.
- Akış: görev tanımı → implementer → spec-reviewer → orkestratör testleri kendisi de çalıştırıp doğrular → commit → docs/REVIZYON_TAKIP.md güncellenir.
- Bir görev iki denemede başarısız olursa üçüncü kez aynı talimatla gönderme. Görevi ve tasarımı yeniden ele al.
