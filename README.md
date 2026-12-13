# 🎓 English Learning Website

Website belajar bahasa Inggris untuk penggunaan pribadi dengan fitur Grammar, Vocabulary, Quiz, dan Progress Tracking.

## 📋 Fitur

- ✅ **Home** dengan Word of the Day
- ✅ **Grammar** - Materi grammar lengkap dengan contoh
- ✅ **Vocabulary** - Kosakata dengan kategori dan audio pronunciation
- ✅ **Quiz** - Quiz interaktif dengan 2 mode (EN→ID / ID→EN)
- ✅ **Favorites** - Simpan vocabulary favorit
- ✅ **Progress** - Tracking hasil belajar dan statistik
- ✅ **Dark Mode** - Tema gelap/terang
- ✅ **Admin Panel** - CRUD Grammar, Vocabulary, Categories
- ✅ **Import/Export CSV** - Backup dan restore data

## 🛠️ Instalasi

### Prasyarat
- XAMPP/Laragon dengan PHP 7.4+ dan MySQL
- Web browser modern

### Langkah Instalasi

1. **Salin folder project ke htdocs**
   ```
   C:\xampp\htdocs\improve_myenglish_skill
   ```

2. **Buat database**
   - Buka phpMyAdmin: http://localhost/phpmyadmin
   - Buat database baru: `english_learning`

3. **Import schema database**
   - Di phpMyAdmin, pilih database `english_learning`
   - Klik tab "Import"
   - Pilih file: `database/schema.sql`
   - Klik "Go"

4. **Konfigurasi database** (opsional)
   - Edit file `config/database.php` jika perlu mengubah kredensial:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'english_learning');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

5. **Akses website**
   - Public: http://localhost/improve_myenglish_skill/public/
   - Admin: http://localhost/improve_myenglish_skill/admin/

### Login Admin Default
- **Username:** admin
- **Password:** admin123

## 📁 Struktur Folder

```
improve_myenglish_skill/
├── admin/                  # Panel admin
│   ├── includes/          # Header & footer admin
│   ├── index.php          # Dashboard
│   ├── grammar.php        # CRUD Grammar
│   ├── vocabulary.php     # CRUD Vocabulary
│   ├── categories.php     # CRUD Categories
│   ├── import.php         # Import CSV
│   ├── export.php         # Export CSV
│   ├── login.php          # Login
│   └── logout.php         # Logout
├── assets/
│   ├── css/               # Stylesheet
│   │   ├── style.css      # Main styles
│   │   ├── components.css # Component styles
│   │   ├── utilities.css  # Utility styles
│   │   └── responsive.css # Responsive styles
│   └── js/
│       ├── main.js        # Main JavaScript
│       └── quiz.js        # Quiz module
├── config/
│   ├── database.php       # Koneksi database
│   └── session.php        # Session handling
├── database/
│   └── schema.sql         # SQL schema & sample data
├── includes/
│   ├── header.php         # Header template
│   └── footer.php         # Footer template
├── process/
│   ├── toggle_favorite.php    # API toggle favorite
│   └── save_quiz_result.php   # API save quiz result
├── public/
│   ├── index.php          # Home page
│   ├── grammar.php        # Grammar list
│   ├── grammar-detail.php # Grammar detail
│   ├── vocabulary.php     # Vocabulary list
│   ├── quiz.php           # Quiz page
│   ├── favorites.php      # Favorites page
│   └── progress.php       # Progress page
└── README.md
```

## 🗄️ Database Schema

### Tables
- `users` - Admin users
- `grammar` - Materi grammar
- `vocab_categories` - Kategori vocabulary
- `vocabularies` - Kosakata
- `favorites` - Vocabulary favorit
- `quiz_results` - Hasil quiz
- `word_of_day` - Kata hari ini
- `settings` - Pengaturan

## 🎨 Fitur UI

- **Responsive Design** - Tampilan optimal di desktop dan mobile
- **Dark Mode** - Toggle tema gelap/terang (disimpan di localStorage)
- **Modern Glassmorphism** - Desain modern dengan efek glass
- **Smooth Animations** - Animasi halus untuk UX yang baik
- **Text-to-Speech** - Audio pronunciation menggunakan Web Speech API

## 📊 Format Import CSV

### Vocabulary
```csv
word_en,word_id,pronunciation,example
Cat,Kucing,/kæt/,The cat is sleeping
Dog,Anjing,/dɔːɡ/,My dog is friendly
```

## 🔒 Keamanan

- Prepared statements (PDO) untuk mencegah SQL injection
- Password hashing dengan bcrypt
- Session-based authentication
- Input validation

## 📝 Catatan

- Pastikan XAMPP/Laragon sudah berjalan sebelum mengakses website
- Ubah password admin default setelah instalasi
- Backup database secara berkala menggunakan fitur Export CSV

## 🚀 Pengembangan Selanjutnya

Ide untuk fitur tambahan:
- [ ] Tambah audio file upload
- [ ] Spaced repetition system
- [ ] Multiple user accounts
- [ ] Leaderboard
- [ ] Mobile app (PWA)

---
Made with ❤️ for learning English
