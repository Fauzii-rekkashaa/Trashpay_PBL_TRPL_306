import 'package:flutter/material.dart';
import 'setoran_shared.dart';
import 'setoran_status_page.dart';

// ---------------------------------------------------------------------------
// HALAMAN BERHASIL: tampil setelah "Konfirmasi Setoran"
// ---------------------------------------------------------------------------
class SetoranBerhasilPage extends StatelessWidget {
  final SetoranDraft draft;
  const SetoranBerhasilPage({super.key, required this.draft});

  SlotKloter get _slot => kSlots[draft.kloter];
  String get _nomor => 'A-${_slot.nomor.toString().padLeft(3, '0')}';
  String get _dilayani => 'A-${(_slot.nomor - 1).clamp(0, 999).toString().padLeft(3, '0')}';
  String get _kodeTiket =>
      'TP-${DateTime.now().year}-0582-A${_slot.nomor.toString().padLeft(3, '0')}';

  void _keBeranda(BuildContext context) {
    Navigator.of(context).popUntil((r) => r.isFirst);
  }

  void _keStatus(BuildContext context) {
    Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => SetoranStatusPage(draft: draft)),
    );
  }

  void _segera(BuildContext context, String fitur) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('$fitur segera hadir'), duration: const Duration(seconds: 1)),
    );
  }

  @override
  Widget build(BuildContext context) {
    // Tombol back HP juga diarahkan ke beranda (bukan kembali ke form).
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _keBeranda(context);
      },
      child: Scaffold(
        backgroundColor: kLatar,
        body: SafeArea(
          child: ListView(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 24),
            children: [
              _hero(),
              const SizedBox(height: 14),
              _kartuAntrean(context),
              const SizedBox(height: 16),
              _kartuRincian(),
              const SizedBox(height: 16),
              _kartuLokasi(context),
              const SizedBox(height: 16),
              _langkahSelanjutnya(),
              const SizedBox(height: 20),
              sTombolBesar('Lihat Status Antrean', () => _keStatus(context)),
              const SizedBox(height: 10),
              SizedBox(
                height: 54,
                width: double.infinity,
                child: TextButton(
                  onPressed: () => _keBeranda(context),
                  style: TextButton.styleFrom(
                    backgroundColor: const Color(0xFFE6F3FF),
                    foregroundColor: kHijauTua,
                    textStyle: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
                  ),
                  child: const Text('Kembali ke Beranda'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  // ---------------- HERO ----------------
  Widget _hero() {
    return Column(
      children: [
        SizedBox(
          height: 150,
          child: Stack(
            alignment: Alignment.center,
            children: [
              Container(
                width: 150,
                height: 150,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: kHijauMuda.withValues(alpha: 0.35),
                ),
              ),
              Container(
                width: 112,
                height: 112,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: kHijauMuda,
                  border: Border.all(color: kHijauTeks.withValues(alpha: 0.5), width: 2),
                ),
              ),
              Container(
                width: 66,
                height: 66,
                decoration: const BoxDecoration(color: kHijauTua, shape: BoxShape.circle),
                child: const Icon(Icons.check_rounded, color: Colors.white, size: 40),
              ),
              Positioned(
                top: 6,
                right: 62,
                child: Container(
                  width: 34,
                  height: 34,
                  decoration: BoxDecoration(
                    color: const Color(0xFFFFE3A3),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(Icons.eco_outlined, size: 18, color: Color(0xFF8A5A00)),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
        sLencana('TRASHPAY • SISTEM TERVERIFIKASI',
            latar: kHijauMuda, warnaTeks: const Color(0xFF0B5A22), ikon: Icons.verified_outlined),
        const SizedBox(height: 14),
        const Text(
          'Pengajuan Antrean\nBerhasil Dikirim!',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 28, height: 1.15, fontWeight: FontWeight.w900, color: kHijauTua),
        ),
        const SizedBox(height: 12),
        const Text(
          'Terima kasih telah berkontribusi menjaga kebersihan lingkungan RT 04 / RW 08 Perumahan Plamo Garden.',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 14, height: 1.5, color: kAbu),
        ),
      ],
    );
  }

  // ---------------- KARTU ANTREAN ----------------
  Widget _kartuAntrean(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: sKartu(),
      child: Column(
        children: [
          Row(
            children: [
              sLencana('Menunggu Giliran',
                  latar: kKuningPucat, warnaTeks: const Color(0xFF8A5A00), ikon: Icons.hourglass_bottom_rounded),
              const Spacer(),
              const Icon(Icons.schedule_rounded, size: 14, color: kAbu),
              const SizedBox(width: 4),
              const Text('Est. ±15 Menit', style: TextStyle(fontSize: 12, color: kAbu)),
            ],
          ),
          const SizedBox(height: 18),
          const Text('NOMOR ANTREAN ANDA',
              style: TextStyle(fontSize: 11, letterSpacing: 0.6, fontWeight: FontWeight.w700, color: kAbu)),
          const SizedBox(height: 8),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(vertical: 14),
            decoration: BoxDecoration(
              color: kHijauPucat,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: kHijauMuda, width: 1.5),
            ),
            child: Column(
              children: [
                Text(_nomor,
                    style: const TextStyle(fontSize: 46, fontWeight: FontWeight.w900, color: kHijauTua, height: 1.1)),
                const Text('Loket 1 • Penimbangan & Kasir',
                    style: TextStyle(fontSize: 12.5, color: kGelap)),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(color: const Color(0xFFE6F3FF), borderRadius: BorderRadius.circular(16)),
            child: Row(
              children: [
                const Icon(Icons.campaign_outlined, color: Color(0xFF0B5A8A), size: 22),
                const SizedBox(width: 10),
                Expanded(
                  child: Text('Sedang Dilayani: $_dilayani (Loket 1)',
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: kGelap)),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  decoration: BoxDecoration(
                    color: const Color(0xFF0B5A8A),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Text('1 Antrean\nLagi',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: Colors.white)),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          _garisPutus(),
          const SizedBox(height: 16),
          SizedBox(
            height: 58,
            width: 230,
            child: CustomPaint(painter: _BarcodePainter(_kodeTiket)),
          ),
          const SizedBox(height: 6),
          Text(_kodeTiket,
              style: const TextStyle(
                  fontSize: 11, letterSpacing: 1.2, fontFamily: 'monospace', fontWeight: FontWeight.w700, color: kAbu)),
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            height: 46,
            child: TextButton.icon(
              onPressed: () => _segera(context, 'Download tiket'),
              icon: const Icon(Icons.download_rounded, size: 18),
              label: const Text('Simpan / Download Tiket QR'),
              style: TextButton.styleFrom(
                backgroundColor: const Color(0xFFE6F3FF),
                foregroundColor: const Color(0xFF0B5A8A),
                textStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _garisPutus() {
    return LayoutBuilder(builder: (context, c) {
      final n = (c.maxWidth / 9).floor();
      return Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: List.generate(n, (_) => Container(width: 5, height: 1.5, color: const Color(0xFFCFD8DC))),
      );
    });
  }

  // ---------------- KARTU RINCIAN ----------------
  Widget _kartuRincian() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: sKartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.receipt_long_outlined, color: kHijauTeks),
              const SizedBox(width: 8),
              const Expanded(
                child: Text('Rincian Sampah Anda',
                    style: TextStyle(fontSize: 17, fontWeight: FontWeight.w900, color: kGelap)),
              ),
              sLencana('Estimasi', latar: kHijauMuda, warnaTeks: const Color(0xFF0B5A22)),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(child: _kolom('Jenis Sampah', draft.jenisNama)),
              Expanded(child: _kolom('', draft.kategoriLabel, kanan: true, tebal: true)),
            ],
          ),
          const Padding(padding: EdgeInsets.symmetric(vertical: 10), child: Divider(height: 1)),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(child: _kolom('Perkiraan Berat', '${sBerat(draft.beratKg)} kg')),
              Expanded(child: _kolom('Ditimbang di lokasi', '', kanan: true)),
            ],
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(color: const Color(0xFFE6F3FF), borderRadius: BorderRadius.circular(16)),
            child: Row(
              children: [
                Container(
                  width: 42,
                  height: 42,
                  decoration: const BoxDecoration(color: kHijauMuda, shape: BoxShape.circle),
                  child: const Icon(Icons.payments_outlined, color: kHijauTua),
                ),
                const SizedBox(width: 12),
                const Expanded(
                  child: Text('Estimasi Pendapatan',
                      style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: kGelap)),
                ),
                Text(sRupiah(draft.estimasi),
                    style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: kHijauTua)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _kolom(String label, String nilai, {bool kanan = false, bool tebal = false}) {
    return Column(
      crossAxisAlignment: kanan ? CrossAxisAlignment.end : CrossAxisAlignment.start,
      children: [
        Text(label.isEmpty ? nilai : label,
            textAlign: kanan ? TextAlign.right : TextAlign.left,
            style: TextStyle(
              fontSize: 12.5,
              color: (tebal && label.isEmpty) ? kGelap : kAbu,
              fontWeight: (tebal && label.isEmpty) ? FontWeight.w800 : FontWeight.w500,
            )),
        if (label.isNotEmpty && nilai.isNotEmpty) ...[
          const SizedBox(height: 4),
          Text(nilai, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: kGelap)),
        ],
      ],
    );
  }

  // ---------------- KARTU LOKASI ----------------
  Widget _kartuLokasi(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: sKartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.location_on_outlined, color: kHijauTeks),
              const SizedBox(width: 8),
              const Expanded(
                child: Text('Lokasi & Jam Operasional',
                    style: TextStyle(fontSize: 17, fontWeight: FontWeight.w900, color: kGelap)),
              ),
              sLencana('Buka', latar: kHijauMuda, warnaTeks: const Color(0xFF0B5A22), titik: true),
            ],
          ),
          const SizedBox(height: 14),
          const Text('Bank Sampah Plamo Garden (Batam Centre)',
              style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: kGelap)),
          const SizedBox(height: 4),
          const Text('Kawasan Perumahan Plamo Garden Blok A/B, Batam Centre, Kep. Riau',
              style: TextStyle(fontSize: 12.5, height: 1.4, color: kAbu)),
          const SizedBox(height: 12),
          ClipRRect(
            borderRadius: BorderRadius.circular(14),
            child: SizedBox(
              height: 130,
              width: double.infinity,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  CustomPaint(painter: _PetaPainter()),
                  Positioned(
                    left: 12,
                    bottom: 12,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(10),
                        boxShadow: const [BoxShadow(color: Color(0x22000000), blurRadius: 6)],
                      ),
                      child: const Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(Icons.navigation_outlined, size: 14, color: Color(0xFF0B5A8A)),
                          SizedBox(width: 6),
                          Text('Jarak: 1.2 km (4 Menit)',
                              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: kGelap)),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          const Row(
            children: [
              Icon(Icons.schedule_rounded, size: 18, color: kAbu),
              SizedBox(width: 8),
              Text('Jam Operasional:', style: TextStyle(fontSize: 13, color: kAbu)),
              Spacer(),
              Text('08.00 - 16.00 WIB',
                  style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: kGelap)),
            ],
          ),
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            height: 50,
            child: ElevatedButton.icon(
              onPressed: () => _segera(context, 'Peta lokasi'),
              icon: const Icon(Icons.directions_outlined, size: 20),
              label: const Text('Lihat Peta Lokasi / Petunjuk Arah'),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF0B5A8A),
                foregroundColor: Colors.white,
                elevation: 0,
                textStyle: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ---------------- LANGKAH SELANJUTNYA ----------------
  Widget _langkahSelanjutnya() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(color: const Color(0xFFE6F3FF), borderRadius: BorderRadius.circular(20)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: const BoxDecoration(color: kHijauMuda, shape: BoxShape.circle),
            child: const Icon(Icons.storefront_outlined, color: kHijauTua),
          ),
          const SizedBox(width: 12),
          const Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Langkah Selanjutnya',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: kGelap)),
                SizedBox(height: 4),
                Text(
                  'Silakan bawa sampah terpilah Anda ke Posko Bank Sampah sesuai jadwal antrean. Pembayaran diterima langsung secara Tunai (Cash) di loket.',
                  style: TextStyle(fontSize: 12.5, height: 1.45, color: kAbu),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// BARCODE (hiasan, dibuat dari kode tiket)
// ---------------------------------------------------------------------------
class _BarcodePainter extends CustomPainter {
  final String kode;
  _BarcodePainter(this.kode);

  @override
  void paint(Canvas canvas, Size size) {
    final cat = Paint()..color = kGelap;
    var x = 0.0;
    var i = 0;
    while (x < size.width) {
      final unit = kode.codeUnitAt(i % kode.length);
      final lebar = 1.5 + (unit % 4) * 1.4;
      if (i.isEven) {
        canvas.drawRect(Rect.fromLTWH(x, 0, lebar, size.height), cat);
      }
      x += lebar + 1.2;
      i++;
    }
  }

  @override
  bool shouldRepaint(covariant _BarcodePainter old) => old.kode != kode;
}

// ---------------------------------------------------------------------------
// PETA (ilustrasi sederhana, bukan peta asli)
// ---------------------------------------------------------------------------
class _PetaPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    canvas.drawRect(Offset.zero & size, Paint()..color = const Color(0xFFE8F1F3));
    final jalan = Paint()
      ..color = Colors.white
      ..strokeWidth = 7
      ..style = PaintingStyle.stroke;
    canvas.drawLine(Offset(0, size.height * 0.30), Offset(size.width, size.height * 0.42), jalan);
    canvas.drawLine(Offset(size.width * 0.45, 0), Offset(size.width * 0.52, size.height), jalan);
    canvas.drawLine(Offset(size.width * 0.82, 0), Offset(size.width * 0.78, size.height), jalan);

    final blok = Paint()..color = const Color(0xFFCFE8D2);
    canvas.drawRRect(
        RRect.fromRectAndRadius(
            Rect.fromLTWH(size.width * 0.58, size.height * 0.12, 70, 34), const Radius.circular(4)),
        blok);
    canvas.drawRRect(
        RRect.fromRectAndRadius(
            Rect.fromLTWH(size.width * 0.12, size.height * 0.52, 46, 24), const Radius.circular(4)),
        blok);

    final tengah = Offset(size.width * 0.48, size.height * 0.40);
    canvas.drawCircle(tengah, 11, Paint()..color = kHijauTeks.withValues(alpha: 0.25));
    canvas.drawCircle(tengah, 6, Paint()..color = kHijauTua);
  }

  @override
  bool shouldRepaint(covariant CustomPainter old) => false;
}