<?php
$pageTitle = 'Instruksi Pembayaran';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

$orderId = $_GET['order_id'] ?? '';
$order = fetchOne("SELECT * FROM subscription_orders WHERE order_id = ?", [$orderId]);

if (!$order) {
    header('Location: ' . BASE_URL . '/public/subscribe.php');
    exit;
}

$paymentMethods = [
    'dana' => [
        'name' => 'DANA',
        'account' => '0812-3456-7890',
        'holder' => 'Improve English',
        'color' => '#118EEA',
        'steps' => [
            'Buka aplikasi DANA',
            'Pilih menu Kirim',
            'Pilih Kirim ke Nomor Telepon',
            'Masukkan nomor: 0812-3456-7890',
            'Masukkan nominal: Rp ' . number_format($order['amount'], 0, ',', '.'),
            'Tulis catatan: ' . $orderId,
            'Lakukan pembayaran & screenshot bukti'
        ]
    ],
    'ovo' => [
        'name' => 'OVO',
        'account' => '0812-3456-7890',
        'holder' => 'Improve English',
        'color' => '#4C2885',
        'steps' => [
            'Buka aplikasi OVO',
            'Pilih menu Transfer',
            'Pilih ke Sesama OVO',
            'Masukkan nomor: 0812-3456-7890',
            'Masukkan nominal: Rp ' . number_format($order['amount'], 0, ',', '.'),
            'Tulis pesan: ' . $orderId,
            'Lakukan pembayaran & screenshot bukti'
        ]
    ],
    'gopay' => [
        'name' => 'GoPay',
        'account' => '0812-3456-7890',
        'holder' => 'Improve English',
        'color' => '#00AA13',
        'steps' => [
            'Buka aplikasi Gojek',
            'Pilih menu Bayar',
            'Masukkan nomor: 0812-3456-7890',
            'Masukkan nominal: Rp ' . number_format($order['amount'], 0, ',', '.'),
            'Tulis catatan: ' . $orderId,
            'Konfirmasi & screenshot bukti'
        ]
    ]
];

$method = $paymentMethods[$order['payment_type']] ?? $paymentMethods['dana'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding: var(--spacing-16) 0;">
    <div class="card animate-fade-in-up" style="max-width: 600px; margin: 0 auto; padding: var(--spacing-8);">

        <div style="text-align: center; margin-bottom: var(--spacing-8);">
            <div
                style="width: 80px; height: 80px; background: <?php echo $method['color']; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto var(--spacing-4); color: white; font-size: 2rem;">
                <i class="fas fa-wallet"></i>
            </div>
            <h1 style="font-size: var(--font-size-2xl); margin-bottom: var(--spacing-2);">Selesaikan Pembayaran</h1>
            <p style="color: var(--text-secondary);">Silakan transfer sesuai nominal berikut</p>
        </div>

        <div
            style="background: var(--bg-tertiary); padding: var(--spacing-6); border-radius: var(--radius-lg); text-align: center; margin-bottom: var(--spacing-8); border: 1px dashed var(--border-light);">
            <p style="margin-bottom: var(--spacing-2); color: var(--text-secondary);">Total Pembayaran</p>
            <h2 style="font-size: 2.5rem; color: var(--primary-600); margin: 0;">
                Rp
                <?php echo number_format($order['amount'], 0, ',', '.'); ?>
            </h2>
            <div
                style="margin-top: var(--spacing-4); display: inline-block; background: var(--warning-50); color: var(--warning-700); padding: var(--spacing-2) var(--spacing-4); border-radius: var(--radius-full); font-size: var(--font-size-sm);">
                <i class="fas fa-clock"></i> Batas waktu: 24 Jam
            </div>
        </div>

        <div style="margin-bottom: var(--spacing-8);">
            <h3 style="font-size: var(--font-size-lg); margin-bottom: var(--spacing-4);">Instruksi Transfer:</h3>

            <div
                style="display: flex; align-items: center; gap: var(--spacing-4); margin-bottom: var(--spacing-6); padding: var(--spacing-4); border: 1px solid var(--border-light); border-radius: var(--radius-lg);">
                <div style="flex: 1;">
                    <span style="color: var(--text-secondary); font-size: var(--font-size-sm);">Nomor
                        <?php echo $method['name']; ?>
                    </span>
                    <div style="font-size: var(--font-size-xl); font-weight: 700; letter-spacing: 1px;">
                        <?php echo $method['account']; ?>
                    </div>
                    <span style="color: var(--text-tertiary); font-size: var(--font-size-sm);">a.n
                        <?php echo $method['holder']; ?>
                    </span>
                </div>
                <button onclick="copyNumber('<?php echo $method['account']; ?>')"
                    class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-copy"></i> Salin
                </button>
            </div>

            <ol style="margin-left: var(--spacing-4); color: var(--text-secondary); line-height: 1.8;">
                <?php foreach ($method['steps'] as $step): ?>
                    <li>
                        <?php echo $step; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>

        <div class="alert alert-info" style="margin-bottom: var(--spacing-6);">
            <i class="fas fa-info-circle"></i> <strong>PENTING:</strong><br>
            Jangan lupa simpan bukti transfer Anda. Konfirmasi pembayaran akan dilakukan secara manual.
        </div>

        <div style="display: grid; gap: var(--spacing-4);">
            <a href="https://wa.me/6281234567890?text=Halo%20Admin,%20saya%20sudah%20transfer%20untuk%20Order%20ID:%20<?php echo $orderId; ?>"
                target="_blank" class="btn btn-success" style="width: 100%;">
                <i class="fab fa-whatsapp"></i> Konfirmasi via WhatsApp
            </a>
            <a href="<?php echo BASE_URL; ?>/public/subscribe.php" class="btn btn-outline-secondary"
                style="width: 100%;">
                Bayar Nanti
            </a>
        </div>

    </div>
</div>

<script>
    function copyNumber(text) {
        navigator.clipboard.writeText(text.replace(/-/g, ''));
        alert('Nomor berhasil disalin!');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>