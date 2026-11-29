<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Services\MidtransService;
use App\Services\OrderCancellationService;
use App\Services\StockReservationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Pengganti backend/api/pesanan_list.php, pesanan_detail.php, pesanan_status.php.
 *
 * PERUBAHAN DIBANDING VERSI LAMA: id_umkm diambil dari token, dan
 * pesanan_detail/pesanan_status sekarang memverifikasi pesanan itu benar
 * milik UMKM yang login (versi PHP Native lama tidak mengecek ini).
 */
class PesananController extends Controller
{
    use ApiResponse;

    public function index(Request $request, MidtransService $midtransService): JsonResponse
    {
        $idUmkm = (int) $request->user()->id_umkm;

        // Sinkronkan kedaluwarsa konfirmasi dan pembayaran sebelum memuat pesanan.
        app(OrderCancellationService::class)->cancelExpiredOrders();

        Artisan::call('pesanan:auto-complete');

        $pendingOrders = Pesanan::where('id_umkm', $idUmkm)
            ->whereIn('metode_pembayaran', ['qris', 'midtrans'])
            ->where(function ($q) {
                $q->where('payment_status', 'pending')
                  ->orWhere('status_pembayaran', 'pending')
                  ->orWhere('status_pembayaran', 'belum_bayar');
            })
            ->whereNotIn('status_pesanan', ['selesai', 'ditolak'])
            ->orderByDesc('tanggal_pesan')
            ->take(5)
            ->get();

        foreach ($pendingOrders as $pendingOrder) {
            $this->syncPaymentStatus($pendingOrder, $midtransService);
        }

        $pesanan = Pesanan::with(['items.produk', 'pelanggan'])
            ->where('id_umkm', $idUmkm)
            ->orderByRaw("FIELD(status_pesanan, 'po_baru', 'diterima', 'diproses', 'diantar', 'selesai', 'ditolak')")
            ->orderByDesc('tanggal_pesan')
            ->get();

        $data = $pesanan->map(fn (Pesanan $p) => $p->keFormatJson())->all();

        return $this->sukses(count($data) . ' pesanan dimuat.', $data);
    }

    public function show(Request $request, MidtransService $midtransService): JsonResponse
    {
        $idPesanan = trim((string) $request->query('id_pesanan', ''));
        if ($idPesanan === '') {
            return $this->gagal('Parameter id_pesanan wajib diisi.', 400);
        }

        $pesanan = Pesanan::with(['items.produk', 'pelanggan'])
            ->where('id_pesanan', $idPesanan)
            ->where('id_umkm', (int) $request->user()->id_umkm)
            ->first();

        if (!$pesanan) {
            return $this->gagal('Pesanan tidak ditemukan.', 404);
        }

        $this->syncPaymentStatus($pesanan, $midtransService);

        // Auto-cancel lazy check jika batas konfirmasi telah terlewati
        if ($pesanan->status_pesanan === 'po_baru' && $pesanan->batas_konfirmasi && $pesanan->batas_konfirmasi <= now()) {
            app(OrderCancellationService::class)->cancelOrder(
                $pesanan,
                'sistem',
                'Batas waktu konfirmasi UMKM telah berakhir.'
            );
            $pesanan->refresh();
        }

        return $this->sukses('Detail pesanan dimuat.', $pesanan->keFormatJson());
    }

    private function syncPaymentStatus(Pesanan $order, MidtransService $midtransService): void
    {
        if (!in_array($order->metode_pembayaran, ['qris', 'midtrans'], true)
            || in_array($order->payment_status, ['paid', 'failed'], true)) {
            return;
        }

        $midtransOrderId = $order->midtrans_order_id ?: ($order->id_checkout ?: $order->id_pesanan);

        try {
            $payload = $midtransService->getTransactionStatus($midtransOrderId);
        } catch (\Throwable $exception) {
            $payload = $midtransService->verifyViaApi($midtransOrderId);
            if (empty($payload)) {
                Log::warning('Midtrans status sync failed in UMKM PesananController', [
                    'order_id' => $order->id_pesanan,
                    'message' => $exception->getMessage(),
                ]);
                return;
            }
        }

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $newStatus = match ($transactionStatus) {
            'capture', 'settlement' => in_array($order->skema_po, ['dp_30', 'dp_50'], true) ? 'dp_terbayar' : 'paid',
            'deny', 'cancel', 'expire' => 'failed',
            default => 'pending',
        };
        $newOrderStatus = match ($newStatus) {
            'failed' => 'ditolak',
            default => $order->status_pesanan,
        };

        if ($newStatus !== ($order->payment_status ?? 'pending')
            || $newOrderStatus !== $order->status_pesanan) {
            $changes = [
                'status_pembayaran' => $newStatus,
                'payment_status' => $newStatus,
                'status_pesanan' => $newOrderStatus,
            ];
            if ($newStatus === 'paid' || $newStatus === 'dp_terbayar') {
                $changes['dibayar_pada'] = now();
            } elseif ($newOrderStatus === 'ditolak' && $order->status_pesanan !== 'ditolak') {
                if ($order->status_pesanan === 'diterima') {
                    Produk::restoreStockForOrder($order);
                }
                $changes['alasan_batal'] = 'Pembayaran dibatalkan atau kedaluwarsa (' . $transactionStatus . ').';
                $changes['dibatalkan_oleh'] = 'sistem';
                $changes['dibatalkan_pada'] = now();
            }
            $order->update($changes);
            $order->refresh();
        }
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $idPesanan = trim((string) $request->input('id_pesanan', ''));
        $status    = (string) $request->input('status', '');

        if ($idPesanan === '') {
            return $this->gagal('Parameter id_pesanan wajib diisi.', 400);
        }
        $allowedTransitions = [
            'po_baru' => ['diterima', 'ditolak'],
            'menunggu_konfirmasi' => ['diterima', 'ditolak'],
            'reviewing' => ['diterima', 'ditolak'],
            'diterima' => ['diproses', 'ditolak'],
            'diproses' => ['diantar'],
            'diantar' => ['selesai'],
            'ditolak' => [],
            'selesai' => [],
        ];

        if (!isset($allowedTransitions[$status])) {
            return $this->gagal('Status pesanan tidak valid.', 400);
        }

        $pesanan = Pesanan::with('items')
            ->where('id_pesanan', $idPesanan)
            ->where('id_umkm', (int) $request->user()->id_umkm)
            ->first();

        if (!$pesanan) {
            return $this->gagal('Pesanan tidak ditemukan.', 404);
        }
        if (!in_array($status, $allowedTransitions[$pesanan->status_pesanan] ?? [], true)) {
            return $this->gagal(
                'Transisi status tidak valid dari "' . $pesanan->status_pesanan
                    . '" ke "' . $status . '".',
                409
            );
        }

        try {
            DB::transaction(function () use ($pesanan, $status, $request) {
                if ($status === 'ditolak') {
                    app(OrderCancellationService::class)->cancelOrder(
                        $pesanan,
                        'umkm',
                        trim((string) $request->input('alasan', 'Pesanan ditolak oleh penjual.'))
                    );
                    return;
                }

                $pesanan->status_pesanan = $status;

                if ($status === 'diantar') {
                    $pesanan->waktu_diantar = now();
                } elseif ($status === 'selesai') {
                    $pesanan->waktu_selesai = now();
                    // COD: saat UMKM menandai pesanan selesai, uang sudah diterima di tempat.
                    // Pastikan kedua kolom payment ditandai lunas agar dashboard omzet menghitungnya.
                    if (in_array($pesanan->payment_status, ['cod_pending', 'bayar_di_tempat', null], true)
                        && $pesanan->metode_pembayaran === 'cod') {
                        $pesanan->payment_status   = 'paid';
                        $pesanan->status_pembayaran = 'lunas';
                        $pesanan->dibayar_pada      = now();
                    }
                }

                if ($status === 'diterima') {
                    $productIds = $pesanan->items
                        ->pluck('id_produk')
                        ->filter()
                        ->map(static fn ($id): int => (int) $id)
                        ->unique()
                        ->values()
                        ->all();
                    $lockedProducts = Produk::query()
                        ->whereIn('id_produk', $productIds)
                        ->orderBy('id_produk')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id_produk');
                    $stockRequests = [];
                    foreach ($pesanan->items as $item) {
                        if ($item->id_produk === null) {
                            continue;
                        }
                        $productId = (int) $item->id_produk;
                        $product = $lockedProducts->get($productId);
                        $isPreorder = $item->jenis_pesanan !== null
                            ? $item->jenis_pesanan === 'preorder'
                            : ($product?->isPreOrder() ?? false);
                        if ($product && !$isPreorder) {
                            $stockRequests[$productId] = ($stockRequests[$productId] ?? 0) + (int) $item->jumlah;
                        }
                    }

                    $reservedQuantities = app(StockReservationService::class)
                        ->reservedReadyStock(array_keys($stockRequests));
                    foreach ($stockRequests as $productId => $requested) {
                        $product = $lockedProducts->get($productId);
                        $reserved = $reservedQuantities[$productId] ?? 0;
                        if (!$product || (int) $product->stok < max($requested, $reserved)) {
                            throw new \RuntimeException(
                                'Stok produk "' . ($product?->nama_produk ?? 'tidak diketahui') .
                                '" tidak mencukupi untuk pesanan yang sedang menunggu. Tambah stok atau tolak pesanan.'
                            );
                        }
                        $qty = max(0, (int) $requested);
                        Produk::where('id_produk', $productId)->update([
                            'stok' => DB::raw("CASE WHEN stok >= {$qty} THEN stok - {$qty} ELSE 0 END"),
                        ]);
                    }
                    $pesanan->save();
                } else {
                    $pesanan->save();
                }
            });
        } catch (\RuntimeException $e) {
            return $this->gagal($e->getMessage(), 409);
        } catch (\Throwable $e) {
            return $this->gagal('Gagal memperbarui status pesanan: ' . $e->getMessage(), 500);
        }

        $pesan = $status === 'diterima'
            ? 'Pesanan ' . $idPesanan . ' diterima. Stok produk sudah disesuaikan.'
            : 'Status pesanan ' . $idPesanan . ' berhasil diubah menjadi ' . $status . '.';

        $baru = $pesanan->fresh(['items.produk', 'pelanggan']);

        return $this->sukses($pesan, $baru->keFormatJson());
    }
}
