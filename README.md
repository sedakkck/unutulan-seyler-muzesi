# Unutulan Şeyler Müzesi

İnternet Programcılığı II dersi PHP projesi. Kullanıcılar kendi dijital müzelerini kurar, eser (fotoğraf, nesne, mektup, anı) ekler, tema ve yerleşim seçer, müzelerini herkese açar ya da gizli tutar ve başkalarının müzelerini gezer. Veritabanı yok, veri JSON dosyalarında saklanır.

## Çalışan özellikler
- **CRUD:** eser ekleme, listeleme, ayrıntı görme, güncelleme ve silme. Müze bilgilerini güncelleme.
- **Kalıcı veri:** `data/` klasöründeki JSON dosyaları (PHP okur ve yazar, `flock` ile kilitli). Her kaydın değişmeyen kimliği var (`a_...`, `m_...`, `u_...`). Dosya bozuksa veri ezilmez, hata sayfası gösterilir.
- **Giriş:** `password_hash` ile saklama, `password_verify` ile doğrulama, PHP oturumu, çıkış. Korunan sayfalar ve veri değiştiren işlemler sunucuda kontrol edilir (CSRF belirteci, sahiplik kontrolü).
- **Doğrulama ve mesajlar:** alanlar PHP tarafında denetlenir, hata hangi alanın düzeltileceğini söyler. Başarı, hata ve boş liste mesajları var.
- **localStorage:** Keşfet sayfasında **kart/liste görünümü** ve **sıralama** tercihi saklanır, sayfa yeniden açılınca uygulanır.
- **Profil ve çoklu müze:** her kullanıcının bir profili (`profile.php`: fotoğraf, tanıtım yazısı, müze ve eser sayısı) ve istediği kadar müzesi olabilir. Ziyaretçi profilde yalnızca herkese açık müzeleri görür. Müze yönetimi `dashboard.php?id=...`, yeni müze `new-museum.php`, müze silme `delete-museum.php`.
- **Yönetici:** `data/users.json` içinde `"role": "admin"` olan kullanıcı `admin.php` ile tüm müzeleri yönetebilir.
- **Ek özellikler:** zaman çizelgesi, giriş kartı (yazdırılabilir), ziyaretçi defteri, Keşfet'te arama/kategori/sıralama, rastgele müze, altı tema ve üç yerleşim.

## XAMPP ile çalıştırma
1. Bu klasörü `C:\xampp\htdocs\unutulan-seyler-muzesi` içine kopyala.
2. XAMPP Control Panel'den **Apache**'yi başlat.
3. Tarayıcıda `http://localhost/unutulan-seyler-muzesi/` adresini aç (varsayılan port 80. Farklıysa `http://localhost:8080/...` gibi).
4. Fotoğraf yüklemek için `php.ini` içinde `upload_max_filesize = 40M` ve `post_max_size = 40M` yap, Apache'yi yeniden başlat.
5. `data/` ve `uploads/` klasörleri yazılabilir olmalı (XAMPP'te normalde öyledir).

## Veri dosyaları
| Dosya | İçerik |
|---|---|
| `data/users.json` | Kullanıcılar (parola yalnızca hash olarak) |
| `data/museums.json` | Müzeler |
| `data/artifacts.json` | Eserler |
| `data/guestbook.json` | Ziyaretçi defteri mesajları |
| `uploads/` | Yüklenen fotoğraflar (rastgele adlı) |

`data/` ve `includes/` klasörlerinde `.htaccess` ile web erişimi kapalıdır: `http://localhost/unutulan-seyler-muzesi/data/users.json` açılınca **403** gelmelidir.

## Deneme hesabı (yalnızca bu projeye ait, sentetik)
- E-posta: `demo@ornek.com`
- Parola: `Demo1234!`

Hesapta herkese açık örnek müzeler ve eserler bulunur ("Yazlık Anıları", "Üniversitenin en güzel hediyesi"). Diğer örnek müzeler de aynı parolayla açılır: `zehra@ornek.com`, `melike@ornek.com`, `selda@ornek.com`, `can@ornek.com` (kullanıcı adı: Nisa). `demo` hesabı **yönetici**dir: menüdeki **Yönetim** sayfasında tüm müzeler listelenir; "Yönet" denince o müzeyi sahibi gibi düzenleyebilir. Yönetici rolü yalnızca `data/users.json` içinde `"role": "admin"` ile elle verilir; kayıt formu bunu veremez. İstersen `Müzeni kur` sayfasından yeni hesap da açabilirsin.

## localStorage'da saklananlar
- `exploreView`: Keşfet'te `grid` ya da `list` görünümü.
- `exploreSort`: Keşfet sıralaması (`new`, `most`, `az`).

Parola, hash ya da giriş yetkisi localStorage'da tutulmaz. Giriş durumu yalnızca PHP oturumundadır.

## Bilinen eksikler
- Parola sıfırlama ve parola değiştirme yok.
- Giriş denemesi sınırlaması (brute force koruması) yok.
- Koleksiyon odaları (müzeyi bölümlere ayırma) yapılmadı.
- Çok sayıda eşzamanlı kullanıcı için JSON yerine veritabanı daha uygun olurdu.

## Dosya işaretleri
Adının sonunda `_` olan dosyalar projenin temel konularını içerir (sunumda bunlar anlatılır):
- **Giriş ve oturum:** `register_.php`, `login_.php`, `logout_.php`
- **CRUD (eser ekle, güncelle, sil):** `add-artifact_.php`, `edit-artifact_.php`, `delete-artifact_.php`, `includes/artifact-form_.php`
- **JSON okuma/yazma, doğrulama, oturum, CSRF:** `includes/functions_.php`
- **Listeleme, arama ve localStorage:** `explore_.php`, `assets/js/main_.js`
