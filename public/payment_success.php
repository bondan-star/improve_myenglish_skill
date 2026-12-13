<?php
$pageTitle = 'Payment Success';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$orderId = $_GET['order_id'] ?? '';

if (!$orderId) {
    header('Location: ' . BASE_URL . '/public/subscribe.php');
    exit;
}

// Get order details
$order = fetchOne("SELECT * FROM subscription_orders WHERE order_id = ?", [$orderId]);

if (!$order) {
    header('Location: ' . BASE_URL . '/public/subscribe.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding: var(--spacing-16) 0; text-align: center;">
    <div class="card" style="max-width: 600px; margin: 0 auto; padding: var(--spacing-10);">

        <?php if ($order['status'] === 'success'): ?>
            <!-- Success State -->
            <div class="animate-fade-in-up">
                <div
                    style="width: 100px; height: 100px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto var(--spacing-6); box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);">
                    <i class="fas fa-check" style="font-size: 3rem; color: white;"></i>
                </div>

                <h1 style="font-size: var(--font-size-3xl); margin-bottom: var(--spacing-4); color: var(--success-600);">
                    Pembayaran Berhasil!
                </h1>

                <p style="font-size: var(--font-size-lg); color: var(--text-secondary); margin-bottom: var(--spacing-6);">
                    Terima kasih! Langganan Anda telah aktif.
                </p>

                <div
                    style="background: var(--bg-tertiary); padding: var(--spacing-6); border-radius: var(--radius-lg); margin-bottom: var(--spacing-6);">
                    <div style="display: grid; gap: var(--spacing-4); text-align: left;">
                        <div>
                            <strong style="color: var(--text-tertiary); font-size: var(--font-size-sm);">Order ID</strong>
                            <p style="font-size: var(--font-size-lg); margin: 0;">
                                <?php echo htmlspecialchars($order['order_id']); ?>
                            </p>
                        </div>
                        <div>
                            <strong style="color: var(--text-tertiary); font-size: var(--font-size-sm);">Paket</strong>
                            <p style="font-size: var(--font-size-lg); margin: 0; text-transform: capitalize;">
                                <?php echo htmlspecialchars($order['package_type']); ?>
                            </p>
                        </div>
                        <div>
                            <strong style="color: var(--text-tertiary); font-size: var(--font-size-sm);">Total
                                Pembayaran</strong>
                            <p
                                style="font-size: var(--font-size-2xl); margin: 0; color: var(--primary-600); font-weight: 700;">
                                Rp
                                <?php echo number_format($order['amount'], 0, ',', '.'); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div style="display: flex; gap: var(--spacing-4); justify-content: center; flex-wrap: wrap;">
                    <a href="<?php echo BASE_URL; ?>/public/" class="btn btn-primary">
                        <i class="fas fa-home"></i> Kembali ke Beranda
                    </a>
                    <a href="<?php echo BASE_URL; ?>/public/my_account.php" class="btn btn-outline-primary">
                        <i class="fas fa-user"></i> Lihat Akun Saya
                    </a>
                </div>
            </div>

        <?php else: ?>
            <!-- Pending/Waiting State -->
            <div class="animate-fade-in-up">
                <div
                    style="width: 100px; height: 100px; background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto var(--spacing-6); box-shadow: 0 10px 30px rgba(245, 158, 11, 0.3);">
                    <i class="fas fa-clock" style="font-size: 3rem; color: white;"></i>
                </div>

                <h1 style="font-size: var(--font-size-3xl); margin-bottom: var(--spacing-4); color: var(--warning-600);">
                    Menunggu Pembayaran
                </h1>

                <p style="font-size: var(--font-size-lg); color: var(--text-secondary); margin-bottom: var(--spacing-6);">
                    Pesanan Anda sedang diproses. Silakan selesaikan pembayaran.
                </p>

                <div
                    style="background: var(--bg-tertiary); padding: var(--spacing-6); border-radius: var(--radius-lg); margin-bottom: var(--spacing-6);">
                    <p style="margin: 0;"><strong>Order ID:</strong>
                        <?php echo htmlspecialchars($order['order_id']); ?>
                    </p>
                    <p style="margin: var(--spacing-2) 0 0;"><strong>Status:</strong> <span
                            style="color: var(--warning-600); text-transform: capitalize;">
                            <?php echo htmlspecialchars($order['status']); ?>
                        </span></p>
                </div>

                <a href="<?php echo BASE_URL; ?>/public/subscribe.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Kembali ke Halaman Subscribe
                </a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>