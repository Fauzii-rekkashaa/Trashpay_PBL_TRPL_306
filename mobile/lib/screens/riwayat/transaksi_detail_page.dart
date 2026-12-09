import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'riwayat_transaksi_page.dart';

class TransaksiDetailPage extends StatelessWidget {
  final RiwayatTransaksi data;
  const TransaksiDetailPage({super.key, required this.data});

  static const _hijauTua = Color(0xFF0B6B2B);
  static const _hijauTeks = Color(0xFF1B7F37);
  static const _hijauMuda = Color(0xFFA7F0B5);
  static const _hijauSangatMuda = Color(0xFFCFF5D6);
  static const _latar = Color(0xFFF3F8FF);
  static const _panelBiru = Color(0xFFE6F3FF);
  static const _abu = Color(0xFF5F6B76);
  static const _gelap = Color(0xFF111827);

  // ---------- format ----------
  static String _rupiah(int n) {
    final s = n.toString();
    final buf = StringBuffer();
    for (var i = 0; i < s.length; i++) {
      if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
      buf.write(s[i]);
    }
    return 'Rp$buf';
  }

  static String _tanggal(DateTime d) {
    const bulan = [
      'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
      'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    String dua(int x) => x.toString().padLeft(2, '0');
    return '${d.day} ${bulan[d.month - 1]} ${d.year}, ${dua(d.hour)}:${dua(d.minute)} WIB';
  }

  // ---------- status ----------
  bool get _hijau {
    final s = data.status.toLowerCase();
    return s == 'selesai' || s == 'berhasil';
  }

  bool get _merah => data.status.toLowerCase() == 'ditolak';

  Color get _warnaStatusLatar => _hijau
      ? _hijauMuda
      : _merah
          ? const Color(0xFFFFD9D9)
          : const Color(0xFFFFE9B0);

  Color get _warnaStatusTeks => _hijau
      ? const Color(0xFF0B5A22)
      : _merah
          ? const Color(0xFFB42318)
          : const Color(0xFF8A5A00);

  String get _judulStatus {
    if (_hijau) return 'Transaksi Berhasil';
    if (_merah) return 'Transaksi Ditolak';
    return 'Transaksi Diproses';
  }

  IconData get _ikonStatus {
    if (_hijau) return Icons.check_rounded;
    if (_merah) return Icons.close_rounded;
    return Icons.hourglass_top_rounded;
  }

  Color get _warnaIkonStatus {
    if (_hijau) return const Color(0xFF2E7D32);
    if (_merah) return const Color(0xFFD92D20);
    return const Color(0xFFF59E0B);
  }

  // ---------- berat & tarif (diambil dari teks "4.8 kg" / "6.0 Liter") ----------
  double? get _angka {
    final m = RegExp(r'[\d]+(?:[.,]\d+)?').firstMatch(data.nilaiDetail);
    if (m == null) return null;
    return double.tryParse(m.group(0)!.replaceAll(',', '.'));
  }

  String get _satuan {
    final t = data.nilaiDetail.replaceFirst(RegExp(r'^[\d.,\s]+'), '').trim();
    return t.isEmpty ? 'kg' : t;
  }

  String _fmtAngka(double v) {
    final s = v.toStringAsFixed(1);
    return s.endsWith('.0') ? s.substring(0, s.length - 2) : s.replaceAll('.', ',');
  }

  String _namaKategori() {
    switch (data.kategori) {
      case KategoriSampah.plastik:
        return 'PLASTIK';
      case KategoriSampah.kardus:
        return 'KARDUS';
      case KategoriSampah.minyak:
        return 'MINYAK JELANTAH';
      case KategoriSampah.kaca:
        return 'KACA';
      default:
        return 'SAMPAH DAUR ULANG';
    }
  }

  IconData _ikonKategori() {
    switch (data.kategori) {
      case KategoriSampah.plastik:
        return Icons.water_drop_outlined;
      case KategoriSampah.kardus:
        return Icons.inventory_2_outlined;
      case KategoriSampah.minyak:
        return Icons.oil_barrel_outlined;
      case KategoriSampah.kaca:
        return Icons.liquor_outlined;
      case KategoriSampah.tunai:
        return Icons.account_balance_wallet_outlined;
      default:
        return Icons.recycling_rounded;
    }
  }

  String get _teksStruk {
    final b = StringBuffer()
      ..writeln('STRUK DIGITAL TRASHPAY')
      ..writeln('Plamo Garden Eco-Waste')
      ..writeln('------------------------')
      ..writeln('ID Transaksi : ${data.kode}')
      ..writeln('Waktu        : ${_tanggal(data.waktu)}')
      ..writeln('Transaksi    : ${data.judul}')
      ..writeln('${data.labelDetail} ${data.nilaiDetail}')
      ..writeln('Nominal      : ${data.masuk ? '+' : '-'}${_rupiah(data.nominal)}')
      ..writeln('Status       : ${data.status}');
    return b.toString();
  }

  // ---------- build ----------
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _latar,
      appBar: AppBar(
        backgroundColor: _latar,
        elevation: 0,
        scrolledUnderElevation: 0,
        foregroundColor: _gelap,
        title: const Text(
          'Rincian Transaksi',
          style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
        ),
      ),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
          children: [
            _kartuHasil(),
            const SizedBox(height: 16),
            _kartuRincian(context),
            if (data.masuk) ...[
              const SizedBox(height: 16),
              _kartuSetoran(),
            ],
            const SizedBox(height: 20),
            _tombolUtama(context),
            const SizedBox(height: 10),
            _tombolKedua(context),
            const SizedBox(height: 20),
            const Center(
              child: Text(
                'Gotong royong memilah, lingkungan bersih berkah bersama.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 11, color: _abu),
              ),
            ),
          ],
        ),
      ),
    );
  }

  BoxDecoration get _kartu => BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        boxShadow: const [
          BoxShadow(color: Color(0x14000000), blurRadius: 10, offset: Offset(0, 3)),
        ],
      );

  Widget _kartuHasil() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(16, 28, 16, 24),
      decoration: _kartu,
      child: Column(
        children: [
          Container(
            width: 84,
            height: 84,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: _warnaIkonStatus.withOpacity(0.12),
            ),
            child: Center(
              child: Container(
                width: 64,
                height: 64,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: _warnaIkonStatus,
                ),
                child: Icon(_ikonStatus, color: Colors.white, size: 34),
              ),
            ),
          ),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
            decoration: BoxDecoration(
              color: _warnaStatusLatar,
              borderRadius: BorderRadius.circular(20),
            ),
            child: Text(
              _judulStatus,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w800,
                color: _warnaStatusTeks,
              ),
            ),
          ),
          const SizedBox(height: 10),
          Text(
            '${data.masuk ? '+' : '-'}${_rupiah(data.nominal)}',
            style: TextStyle(
              fontSize: 34,
              fontWeight: FontWeight.w900,
              color: data.masuk ? _hijauTeks : _gelap,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            data.masuk
                ? 'Insentif Setoran Sampah Daur Ulang'
                : 'Penarikan Saldo TrashPay',
            style: const TextStyle(fontSize: 13, color: _abu),
          ),
        ],
      ),
    );
  }

  Widget _kartuRincian(BuildContext context) {
    final metode = data.masuk
        ? (data.lokasi.isNotEmpty ? data.lokasi : 'Masuk ke Saldo TrashPay')
        : data.nilaiDetail;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: _kartu,
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: _panelBiru,
              borderRadius: BorderRadius.circular(14),
            ),
            child: Row(
              children: [
                const Icon(Icons.receipt_long_outlined, color: _abu),
                const SizedBox(width: 10),
                const Expanded(
                  child: Text(
                    'Rincian Transaksi',
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _gelap),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: _hijauSangatMuda,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: const Text(
                    'Otomatis Terbit',
                    style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF0B5A22)),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          _baris(
            'ID Transaksi',
            InkWell(
              onTap: () async {
                await Clipboard.setData(ClipboardData(text: data.kode));
                if (!context.mounted) return;
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('ID transaksi disalin')),
                );
              },
              borderRadius: BorderRadius.circular(8),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                decoration: BoxDecoration(
                  color: _panelBiru,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      data.kode,
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        fontFamily: 'monospace',
                        color: Color(0xFF0B5A22),
                      ),
                    ),
                    const SizedBox(width: 6),
                    const Icon(Icons.copy_rounded, size: 14, color: _hijauTeks),
                  ],
                ),
              ),
            ),
          ),
          _baris('Waktu & Tanggal', _teks(_tanggal(data.waktu))),
          _baris(data.masuk ? 'Lokasi' : 'Metode', _teks(metode)),
          _baris(
            'Status',
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
              decoration: BoxDecoration(
                color: _warnaStatusLatar,
                borderRadius: BorderRadius.circular(20),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(_ikonStatus, size: 15, color: _warnaStatusTeks),
                  const SizedBox(width: 6),
                  Text(
                    data.status,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w800,
                      color: _warnaStatusTeks,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuSetoran() {
    final berat = _angka;
    final tarif = (berat != null && berat > 0) ? (data.nominal / berat).round() : null;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: _kartu,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.circle, size: 9, color: _hijauTeks),
              const SizedBox(width: 8),
              const Expanded(
                child: Text(
                  'Informasi Setoran Terkait',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _gelap),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: _panelBiru,
              borderRadius: BorderRadius.circular(14),
            ),
            child: Row(
              children: [
                Container(
                  width: 52,
                  height: 52,
                  decoration: BoxDecoration(
                    color: _hijauSangatMuda,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(_ikonKategori(), color: _hijauTeks, size: 28),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                        decoration: BoxDecoration(
                          color: const Color(0xFFDDE6EE),
                          borderRadius: BorderRadius.circular(5),
                        ),
                        child: Text(
                          _namaKategori(),
                          style: const TextStyle(
                            fontSize: 9,
                            fontWeight: FontWeight.w800,
                            color: _abu,
                          ),
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        data.judul,
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w800,
                          color: _gelap,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: const Color(0xFFEEF3F7),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Column(
              children: [
                _barisAngka(
                  data.labelDetail.replaceAll(':', ''),
                  berat != null ? '${_fmtAngka(berat)} $_satuan' : data.nilaiDetail,
                  tebal: true,
                ),
                if (tarif != null) ...[
                  const SizedBox(height: 8),
                  _barisAngka('Tarif Kompensasi Warga', '${_rupiah(tarif)} / $_satuan'),
                ],
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 10),
                  child: Divider(height: 1),
                ),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Subtotal Insentif',
                      style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: _gelap),
                    ),
                    Text(
                      _rupiah(data.nominal),
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w900,
                        color: _hijauTeks,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _tombolUtama(BuildContext context) {
    return SizedBox(
      height: 52,
      child: ElevatedButton.icon(
        onPressed: () async {
          await Clipboard.setData(ClipboardData(text: _teksStruk));
          if (!context.mounted) return;
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('Struk disalin, tinggal tempel ke WhatsApp dll.')),
          );
        },
        icon: const Icon(Icons.share_outlined, size: 18),
        label: const Text('Bagikan Struk Digital'),
        style: ElevatedButton.styleFrom(
          backgroundColor: _hijauTua,
          foregroundColor: Colors.white,
          elevation: 0,
          textStyle: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(26)),
        ),
      ),
    );
  }

  Widget _tombolKedua(BuildContext context) {
    return SizedBox(
      height: 52,
      child: ElevatedButton.icon(
        onPressed: () => Navigator.of(context).pop(),
        icon: const Icon(Icons.arrow_back_rounded, size: 18),
        label: const Text('Kembali ke Riwayat'),
        style: ElevatedButton.styleFrom(
          backgroundColor: _hijauSangatMuda,
          foregroundColor: const Color(0xFF0B5A22),
          elevation: 0,
          textStyle: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(26)),
        ),
      ),
    );
  }

  // ---------- potongan kecil ----------
  Widget _baris(String label, Widget nilai) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 9),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Expanded(
            flex: 4,
            child: Text(label, style: const TextStyle(fontSize: 13, color: _abu)),
          ),
          Expanded(
            flex: 6,
            child: Align(alignment: Alignment.centerRight, child: nilai),
          ),
        ],
      ),
    );
  }

  Widget _teks(String t) => Text(
        t,
        textAlign: TextAlign.right,
        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: _gelap),
      );

  Widget _barisAngka(String label, String nilai, {bool tebal = false}) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(fontSize: 12, color: _abu)),
        Text(
          nilai,
          style: TextStyle(
            fontSize: tebal ? 15 : 12,
            fontWeight: FontWeight.w800,
            color: _gelap,
          ),
        ),
      ],
    );
  }
}