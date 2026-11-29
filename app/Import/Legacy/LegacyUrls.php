<?php

namespace App\Import\Legacy;

/**
 * Old static page address -> new address (SPEC §7). A target "page:<slug>" is resolved to the path of the
 * page with that slug; a target starting with "/" is written as it is. Every row is a 301.
 *
 * Image addresses (/uploads/**, /image/**) are not listed here: the fallback controller resolves them
 * through the media records' "legacy_path".
 */
final class LegacyUrls
{
    public const PAGE_PREFIX = 'page:';

    /** @var array<string, string> old path => target */
    public const PAGES = [
        '/index.html' => '/',
        '/tarihcemiz.html' => 'page:tarihcemiz',
        '/degerlerimiz.html' => 'page:degerlerimiz',
        '/baskanmesaj.html' => 'page:baskandan-mesaj',
        '/yonetim-kurulu.html' => 'page:yonetim-kurulu',
        '/denetim-kurulu.html' => 'page:denetim-kurulu',
        '/istisare.html' => 'page:istisare-kurulu',
        '/kurucu-uyeler.html' => 'page:kurucularimiz-ve-onceki-donem-baskanlarimiz',
        '/eski-baskanlar.html' => 'page:kurucularimiz-ve-onceki-donem-baskanlarimiz',
        '/il-temsilciligi.html' => 'page:il-temsilcilikleri',
        '/country.html' => 'page:ulke-temsilcilikleri',
        '/rektorlerimiz.html' => 'page:marmara-universitesi-ve-mumder',
        '/kurumsal-kimlik.html' => 'page:logo-ve-basin-kiti',
        '/downloads/mumder-logo-seti.rar' => 'page:logo-ve-basin-kiti',
        '/burs.html' => 'page:burs',
        '/iletisim.html' => 'page:iletisim',
        '/eski-mezunlarimiz.html' => '/mezunlar/degerli-mezunlarimiz',
        '/kurum.html' => '/mezunlar/anlasmali-kurumlar',
        '/Projeler.html' => '/faaliyetler/projeler',
        '/mediacenter.html' => '/medya/haberler',
        '/navbar.html' => '/',
        '/footer.html' => '/',
    ];

    /** Paths that are deliberately not redirected, with the reason (listed in the report). */
    public const NOT_REDIRECTED = [
        '/admin/**' => 'eski panel; yeni panel /panel, adresi duyurulmaz',
        '/sayfa.php' => 'eski sunucu betiği, karşılığı yok',
        '/js/**' => 'eski site betikleri',
        '/lib/**' => 'eski site kütüphaneleri',
        '/config/**' => 'eski site yapılandırması',
        'tek tek haber adresleri' => 'eski haberlerin kendi adresi yoktu (mediacenter.html içinde açılır pencere)',
    ];
}
