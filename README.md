# NovaChat (InfinityFree Uyumlu PHP Mesajlaşma Uygulaması)

Bu proje, InfinityFree üzerinde çalışabilecek şekilde hazırlanmış **basit ama modern görünümlü** bir mesajlaşma uygulamasıdır.

## Özellikler
- Kullanıcı adı + şifre ile kayıt ve giriş
- Kullanıcı arama ve arkadaş ekleme
- Grup oluşturma
- Birebir (DM) ve grup sohbeti
- Metin mesajı gönderme
- Resim / dosya yükleyip paylaşma

## Kurulum
1. `config/config.example.php` dosyasını `config/config.php` olarak kopyalayın.
2. Veritabanı bilgilerinizi `config/config.php` içinde doldurun.
3. Hosting panelinden bir MySQL veritabanı açın.
4. `database.sql` dosyasını phpMyAdmin ile içeri aktarın.
5. `public/` içeriğini sitenizin `htdocs` klasörüne yükleyin.
6. Kök dizinde `uploads/` klasörünün yazılabilir olduğundan emin olun.

## Dosya Yapısı
- `public/index.php`: Tüm yönlendirme + temel işlemler
- `public/template.php`: Arayüz ve ekranlar
- `public/style.css`: Modern ve responsive tema
- `src/db.php`: PDO bağlantısı
- `src/helpers.php`: Yardımcı fonksiyonlar
- `database.sql`: Tablo şeması

## Güvenlik Notları
- Şifreler `password_hash()` ile saklanır.
- Çıktılar `htmlspecialchars` ile kaçırılır.
- Yüklenen dosyalarda MIME doğrulaması ve maksimum boyut sınırı vardır.

İstersen bir sonraki adımda sana:
- canlı bildirim (AJAX),
- mesaj silme/düzenleme,
- profil fotoğrafı,
- tema seçenekleri
özelliklerini de ekleyebilirim.
