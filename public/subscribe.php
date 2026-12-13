<?php
$pageTitle = 'Subscribe';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

// Add the pricing CSS specifically for this page
$extraScripts = '<link rel="stylesheet" href="' . BASE_URL . '/assets/css/pricing.css">';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Hero Section with Floating Animations -->
<div class="pricing-hero">
    <!-- Floating Background Shapes for User Engagement -->
    <div class="floating-shapes">
        <i class="fas fa-book-open float-icon"></i>
        <i class="fas fa-headphones float-icon"></i>
        <i class="fas fa-graduation-cap float-icon"></i>
        <i class="fas fa-comment-dots float-icon"></i>
    </div>

    <div class="container animate-fade-in-up">
        <h1 class="page-title" style="font-size: 3rem; margin-bottom: var(--spacing-4);">
            Investasi Terbaik untuk <br>
            <span style="color: var(--primary-600);">Masa Depanmu</span>
        </h1>
        <p class="page-subtitle" style="max-width: 600px; margin: 0 auto;">
            Akses ribuan materi grammar, vocabulary, dan quiz tanpa batas. <br>
            Pilih paket yang sesuai dengan gaya belajarmu.
        </p>
    </div>
</div>

<div class="container" style="padding-bottom: var(--spacing-16);">
    <div class="pricing-grid">

        <!-- Paket Sebulan (Basic) -->
        <div class="pricing-card animate-fade-in-up" style="animation-delay: 0.1s;">
            <div class="pricing-header">
                <i class="fas fa-running"
                    style="font-size: 2rem; color: var(--primary-500); margin-bottom: var(--spacing-4);"></i>
                <h3 style="font-size: var(--font-size-xl);">Bulanan</h3>
                <p style="color: var(--text-tertiary);">Untuk mulai belajar santai</p>
            </div>

            <div class="price-tag">
                <span class="price-currency">Rp</span>
                <span class="price-amount">49</span>
                <span class="price-period">.000<span
                        style="font-size: 1rem; color: var(--text-tertiary);">/bln</span></span>
            </div>

            <ul class="pricing-features">
                <li><i class="fas fa-check"></i> Akses semua Grammar</li>
                <li><i class="fas fa-check"></i> 10 Quizzes per hari</li>
                <li><i class="fas fa-check"></i> Simpan Favorites</li>
                <li><i class="fas fa-times"></i> Tanpa Iklan</li>
                <li><i class="fas fa-times"></i> Sertifikat Penyelesaian</li>
            </ul>

            <button class="btn btn-secondary subscribe-btn" data-package="monthly" data-price="49000"
                style="width: 100%; border-radius: var(--radius-full);">
                <i class="fas fa-shopping-cart"></i> Pilih Paket
            </button>
        </div>

        <!-- Paket Setahun (Special - Best Value) -->
        <div class="pricing-card popular animate-fade-in-up" style="animation-delay: 0.2s;">
            <div class="popular-badge">
                <i class="fas fa-star"></i> PILIHAN TERBAIK
            </div>

            <div class="pricing-header">
                <i class="fas fa-rocket"
                    style="font-size: 2.5rem; color: var(--primary-600); margin-bottom: var(--spacing-4);"></i>
                <h3 style="font-size: var(--font-size-2xl); font-weight: 800;">Tahunan</h3>
                <p style="color: var(--text-secondary);">Hemat 30% & Akses Penuh</p>
            </div>

            <div class="price-tag">
                <span class="price-currency">Rp</span>
                <span class="price-amount">399</span>
                <span class="price-period">.000<span
                        style="font-size: 1rem; color: var(--text-tertiary);">/thn</span></span>
            </div>

            <p style="color: var(--success-600); font-weight: 600; font-size: var(--font-size-sm); margin-top: -10px;">
                Hanya Rp 33.250 / bulan
            </p>

            <ul class="pricing-features">
                <li><i class="fas fa-check"></i> <strong>Akses Unlimited Semua Fitur</strong></li>
                <li><i class="fas fa-check"></i> Unlimited Quizzes & Ujian</li>
                <li><i class="fas fa-check"></i> Prioritas Support</li>
                <li><i class="fas fa-check"></i> <strong>Tanpa Iklan</strong></li>
                <li><i class="fas fa-check"></i> Sertifikat Penyelesaian</li>
                <li><i class="fas fa-check"></i> Download Materi PDF</li>
            </ul>

            <button class="btn btn-primary subscribe-btn" data-package="yearly" data-price="399000"
                style="width: 100%; border-radius: var(--radius-full); padding: var(--spacing-4);">
                <i class="fas fa-wallet"></i> Berlangganan Sekarang <i class="fas fa-arrow-right"></i>
            </button>
        </div>

        <!-- Paket Keluarga (Family) -->
        <div class="pricing-card animate-fade-in-up" style="animation-delay: 0.3s;">
            <div class="pricing-header">
                <i class="fas fa-users"
                    style="font-size: 2rem; color: var(--success-500); margin-bottom: var(--spacing-4);"></i>
                <h3 style="font-size: var(--font-size-xl);">Keluarga</h3>
                <p style="color: var(--text-tertiary);">Belajar bersama lebih seru</p>
            </div>

            <div class="price-tag">
                <span class="price-currency">Rp</span>
                <span class="price-amount">89</span>
                <span class="price-period">.000<span
                        style="font-size: 1rem; color: var(--text-tertiary);">/bln</span></span>
            </div>

            <ul class="pricing-features">
                <li><i class="fas fa-check"></i> <strong>Hingga 5 Akun Premium</strong></li>
                <li><i class="fas fa-check"></i> Akses Semua Materi</li>
                <li><i class="fas fa-check"></i> Parental Control</li>
                <li><i class="fas fa-check"></i> Progress masing-masing</li>
                <li><i class="fas fa-check"></i> Tanpa Iklan</li>
            </ul>

            <button class="btn btn-secondary subscribe-btn" data-package="family" data-price="89000"
                style="width: 100%; border-radius: var(--radius-full);">
                <i class="fas fa-shopping-cart"></i> Pilih Paket
            </button>
        </div>

    </div>

    <!-- FAQ / Engagement Section -->
    <div class="card animate-fade-in-up"
        style="margin-top: var(--spacing-8); text-align: center; border: 2px dashed var(--primary-200);">
        <i class="fas fa-gift" style="font-size: 2rem; color: var(--primary-500); margin-bottom: var(--spacing-4);"></i>
        <h3>Masih ragu? Coba Gratis Dulu!</h3>
        <p style="color: var(--text-secondary); margin-bottom: var(--spacing-6);">
            Kamu bisa akses ratusan materi dasar secara gratis selamanya. Upgrade kapan saja saat kamu siap.
        </p>
        <a href="index.php" class="btn btn-outline-primary">
            Lihat Materi Gratis
        </a>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal"
    style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); z-index: 9999; align-items: center; justify-content: center;">
    <div class="card"
        style="max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; position: relative; animation: slideUp 0.3s ease; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
        <button id="closeModal"
            style="position: absolute; top: 20px; right: 20px; background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-tertiary); transition: color 0.3s;">
            <i class="fas fa-times"></i>
        </button>

        <div style="text-align: center; margin-bottom: var(--spacing-6);">
            <i class="fas fa-wallet"
                style="font-size: 3rem; color: var(--primary-600); margin-bottom: var(--spacing-4);"></i>
            <h2 style="margin-bottom: var(--spacing-2);">Pilih Metode Pembayaran</h2>
            <p style="color: var(--text-secondary);">Transfer ke salah satu e-wallet berikut</p>
        </div>

        <div id="orderSummary"
            style="background: var(--bg-tertiary); padding: var(--spacing-4); border-radius: var(--radius-lg); margin-bottom: var(--spacing-6);">
            <div style="display: flex; justify-content: space-between; margin-bottom: var(--spacing-2);">
                <span style="color: var(--text-secondary);">Paket:</span>
                <strong id="packageName"></strong>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span style="color: var(--text-secondary);">Total:</span>
                <strong id="totalPrice" style="font-size: var(--font-size-xl); color: var(--primary-600);"></strong>
            </div>
        </div>

        <div style="display: grid; gap: var(--spacing-4);">
            <!-- DANA -->
            <button class="payment-method-btn" data-method="dana"
                style="display: flex; align-items: center; gap: var(--spacing-4); padding: var(--spacing-4); border: 2px solid var(--border-light); border-radius: var(--radius-lg); background: var(--bg-primary); cursor: pointer; transition: all 0.3s;">
                <div
                    style="width: 60px; height: 60px; background: linear-gradient(135deg, #118EEA, #0A5FCC); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-wallet" style="font-size: 1.5rem; color: white;"></i>
                </div>
                <div style="flex: 1; text-align: left;">
                    <strong
                        style="display: block; font-size: var(--font-size-lg); color: var(--text-primary);">DANA</strong>
                    <span style="color: var(--text-tertiary); font-size: var(--font-size-sm);">Transfer via DANA</span>
                </div>
                <i class="fas fa-chevron-right" style="color: var(--text-tertiary);"></i>
            </button>

            <!-- OVO -->
            <button class="payment-method-btn" data-method="ovo"
                style="display: flex; align-items: center; gap: var(--spacing-4); padding: var(--spacing-4); border: 2px solid var(--border-light); border-radius: var(--radius-lg); background: var(--bg-primary); cursor: pointer; transition: all 0.3s;">
                <div
                    style="width: 60px; height: 60px; background: linear-gradient(135deg, #4C2885, #6B3FA0); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-mobile-alt" style="font-size: 1.5rem; color: white;"></i>
                </div>
                <div style="flex: 1; text-align: left;">
                    <strong
                        style="display: block; font-size: var(--font-size-lg); color: var(--text-primary);">OVO</strong>
                    <span style="color: var(--text-tertiary); font-size: var(--font-size-sm);">Transfer via OVO</span>
                </div>
                <i class="fas fa-chevron-right" style="color: var(--text-tertiary);"></i>
            </button>

            <!-- GoPay -->
            <button class="payment-method-btn" data-method="gopay"
                style="display: flex; align-items: center; gap: var(--spacing-4); padding: var(--spacing-4); border: 2px solid var(--border-light); border-radius: var(--radius-lg); background: var(--bg-primary); cursor: pointer; transition: all 0.3s;">
                <div
                    style="width: 60px; height: 60px; background: linear-gradient(135deg, #00AA13, #008C0E); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-qrcode" style="font-size: 1.5rem; color: white;"></i>
                </div>
                <div style="flex: 1; text-align: left;">
                    <strong
                        style="display: block; font-size: var(--font-size-lg); color: var(--text-primary);">GoPay</strong>
                    <span style="color: var(--text-tertiary); font-size: var(--font-size-sm);">Transfer via GoPay</span>
                </div>
                <i class="fas fa-chevron-right" style="color: var(--text-tertiary);"></i>
            </button>
        </div>
    </div>
</div>

<style>
    .payment-method-btn:hover {
        border-color: var(--primary-500) !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    @keyframes slideUp {
        from {
            transform: translateY(20px);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('paymentModal');
        const closeBtn = document.getElementById('closeModal');
        const subscribeButtons = document.querySelectorAll('.subscribe-btn');
        const paymentMethodBtns = document.querySelectorAll('.payment-method-btn');

        let selectedPackage = '';
        let selectedPrice = 0;

        // Open modal when subscribe button clicked
        subscribeButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                selectedPackage = this.dataset.package;
                selectedPrice = parseInt(this.dataset.price);

                // Update modal content
                const packageNames = {
                    'monthly': 'Paket Bulanan',
                    'yearly': 'Paket Tahunan',
                    'family': 'Paket Keluarga'
                };

                document.getElementById('packageName').textContent = packageNames[selectedPackage];
                document.getElementById('totalPrice').textContent = 'Rp ' + selectedPrice.toLocaleString('id-ID');

                // Show modal
                modal.style.display = 'flex';
            });
        });

        // Close modal
        closeBtn.addEventListener('click', () => {
            modal.style.display = 'none';
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });

        // Handle payment method selection
        paymentMethodBtns.forEach(btn => {
            btn.addEventListener('click', async function () {
                const method = this.dataset.method;
                const originalHTML = this.innerHTML;

                this.disabled = true;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';

                try {
                    const formData = new FormData();
                    formData.append('package', selectedPackage);
                    formData.append('payment_method', method);

                    const response = await fetch('<?php echo BASE_URL; ?>/process/create_simple_payment.php', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        window.location.href = '<?php echo BASE_URL; ?>/public/payment_instruction.php?order_id=' + result.order_id;
                    } else {
                        alert(result.message || 'Gagal membuat order. Silakan coba lagi.');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan. Silakan coba lagi.');
                } finally {
                    this.disabled = false;
                    this.innerHTML = originalHTML;
                }
            });
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>