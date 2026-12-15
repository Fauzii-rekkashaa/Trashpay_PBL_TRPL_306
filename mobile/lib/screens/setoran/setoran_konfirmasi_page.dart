import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import 'setoran_berhasil_page.dart';
import 'setoran_shared.dart';

// ---------------------------------------------------------------------------
// LANGKAH 4: KONFIRMASI SETORAN
// ---------------------------------------------------------------------------
class SetoranKonfirmasiPage extends StatefulWidget {
  final SetoranDraft draft;
  const SetoranKonfirmasiPage({super.key, required this.draft});

  @override
  State<SetoranKonfirmasiPage> createState() => _SetoranKonfirmasiPageState();
}

class _SetoranKonfirmasiPageState extends State<SetoranKonfirmasiPage> {
  final ApiService _api = ApiService();
  bool _setuju = false;
  bool _mengirim = false;

  SetoranDraft get d => widget.draft;

  String _ymd(DateTime t) =>
      '${t.year}-${t.month.toString().padLeft(2, '0')}-${t.day.toString().padLeft(2, '0')}';

  /// Ambil pesan dari respons server (422 / 409 / dll). Aman untuk Dio maupun exception lain.
  String _pesanGalat(Object e) {
    try {
      final data = (e as dynamic).response?.data;
      if (data is Map) {
        final errs = data['errors'];
        if (errs is Map && errs.isNotEmpty) {
          final pertama = errs.values.first;
          if (pertama is List && pertama.isNotEmpty) return pertama.first.toString();
        }
        if (data['message'] is String) return data['message'] as String;
      }
    } catch (_) {}
    return 'Setoran belum bisa dikirim. Periksa koneksi lalu coba lagi.';
  }

  Future<void> _konfirmasi() async {
    if (_mengirim) return;

    final slot = kSlots[d.kloter];
    setState(() => _mengirim = true);

    try {
      final form = FormData();
      form.fields.addAll([
        MapEntry('jenis_id', '${d.jenisId}'),
        MapEntry('berat_kg', d.beratKg.toStringAsFixed(1)),
        MapEntry('jadwal_id', '${slot.jadwalId}'),
        MapEntry('tanggal', _ymd(d.tanggal)),
        MapEntry('deskripsi', d.deskripsi),
        MapEntry('catatan', d.catatan),
      ]);
      for (final f in d.foto) {
        final nama = f.path.split(RegExp(r'[\\/]')).last;
        form.files.add(MapEntry('foto[]', await MultipartFile.fromFile(f.path, filename: nama)));
      }

      final res = await _api.ajukanSetoran(form);

      final data = res.data is Map ? res.data['data'] : null;
      final nomor = data is Map ? int.tryParse('${data['nomor_antrean']}') : null;

      // simpan nomor antrean asli supaya halaman berhasil / status menampilkan nomor yang benar
      kSlots[d.kloter] = SlotKloter(
        slot.nama,
        slot.jam,
        slot.info,
        nomor ?? slot.nomor,
        penuh: slot.penuh,
        disarankan: slot.disarankan,
        jadwalId: slot.jadwalId,
        tanggal: slot.tanggal,
      );

      if (!mounted) return;
      Navigator.of(context).pushReplacement(
        MaterialPageRoute(builder: (_) => SetoranBerhasilPage(draft: d)),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _mengirim = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(_pesanGalat(e))),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final slot = kSlots[d.kloter];
    final f = d.foto.isEmpty ? null : d.foto.first;

    return Scaffold(
      backgroundColor: kLatar,
      appBar: sAppBar('Konfirmasi Setoran'),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
          children: [
            const BarProgres(langkah: 4),
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: sKartu(),
              child: Row(
                children: [
                  Stack(
                    children: [
                      if (f != null)
                        sFotoKecil(f, ukuran: 92, radius: 16)
                      else
                        Container(
                          width: 92,
                          height: 92,
                          decoration:
                              BoxDecoration(color: kBiruPucat, borderRadius: BorderRadius.circular(16)),
                          child: const Icon(Icons.image_outlined, color: kAbu),
                        ),
                      Positioned(
                        left: 6,
                        right: 6,
                        bottom: 6,
                        child: Container(
                          padding: const EdgeInsets.symmetric(vertical: 3),
                          decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.92), borderRadius: BorderRadius.circular(8)),
                          child: const Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.verified, size: 11, color: kHijauTua),
                              SizedBox(width: 3),
                              Text('Foto Sah', style: TextStyle(fontSize: 9, fontWeight: FontWeight.w800)),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        sLencana(d.kategoriLabel,
                            latar: kHijauMuda, warnaTeks: const Color(0xFF0B5A22), ikon: Icons.eco_outlined),
                        const SizedBox(height: 6),
                        Text(d.namaPendek,
                            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: kGelap)),
                        if (d.deskripsi.isNotEmpty)
                          Text(d.deskripsi,
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(fontSize: 12, color: kAbu)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(color: kHijauPucat, borderRadius: BorderRadius.circular(22)),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Estimasi Penerimaan Tunai di Loket',
                      style: TextStyle(fontSize: 12, color: kAbu)),
                  const SizedBox(height: 4),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text('± ${sRupiah(d.estimasi)}',
                          style: const TextStyle(fontSize: 30, fontWeight: FontWeight.w900, color: kHijauTua)),
                      const SizedBox(width: 6),
                      Padding(
                        padding: const EdgeInsets.only(bottom: 5),
                        child: Text('(${sBerat(d.beratKg)} kg)',
                            style: const TextStyle(fontSize: 11, color: kAbu)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.75), borderRadius: BorderRadius.circular(14)),
                    child: const Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(Icons.info_outline, size: 18, color: kAbu),
                        SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            'Pembayaran tunai langsung (cash) akan diserahkan oleh petugas loket posko setelah penimbangan digital selesai.',
                            style: TextStyle(fontSize: 12, color: kGelap, height: 1.4),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: sKartu(),
              child: Column(
                children: [
                  Row(
                    children: [
                      const Icon(Icons.fact_check_outlined, color: kHijauTeks),
                      const SizedBox(width: 8),
                      const Expanded(
                        child: Text('Rincian Setoran Posko',
                            style: TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: kGelap)),
                      ),
                      sLencana('Posko RT 04', latar: const Color(0xFFDDE6EE), warnaTeks: kAbu),
                    ],
                  ),
                  const SizedBox(height: 10),
                  _rincian(Icons.category_outlined, 'Jenis Sampah', d.jenisNama),
                  _rincian(Icons.scale_outlined, 'Perkiraan Berat', '${sBerat(d.beratKg)} kg'),
                  _rincian(Icons.payments_outlined, 'Metode Pembayaran', 'Tunai Langsung (Cash di Loket)',
                      hijau: true),
                  _rincian(Icons.storefront_outlined, 'Metode', 'Antrean di Posko Bank Sampah'),
                  _rincian(Icons.pin_outlined, 'Estimasi Antrean', 'Nomor #${slot.nomor} (± 5 mnt)', hijau: true),
                  _rincian(Icons.location_on_outlined, 'Lokasi Posko',
                      'Bank Sampah Plamo Garden\nJl. Angsana No. 1'),
                  _rincian(Icons.schedule_rounded, 'Jam Operasional Posko',
                      '${sTanggal(d.tanggal)}\n${slot.jam} WIB',
                      hijau: true),
                  if (d.catatan.isNotEmpty) _rincian(Icons.chat_bubble_outline_rounded, 'Catatan', d.catatan),
                ],
              ),
            ),
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(color: const Color(0xFFDCEEF7), borderRadius: BorderRadius.circular(20)),
              child: Row(
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: const BoxDecoration(color: kHijauMuda, shape: BoxShape.circle),
                    child: const Icon(Icons.park_outlined, color: kHijauTua),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('KONTRIBUSI LINGKUNGAN RT 04',
                            style: TextStyle(fontSize: 10, fontWeight: FontWeight.w900, color: kHijauTua)),
                        const SizedBox(height: 2),
                        Text(
                          'Setoran ini menyumbang pengurangan jejak karbon setara ~${d.co2.toStringAsFixed(1)} kg CO₂.',
                          style: const TextStyle(fontSize: 12, color: kGelap, height: 1.35),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            InkWell(
              onTap: () => setState(() => _setuju = !_setuju),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Checkbox(
                    value: _setuju,
                    activeColor: kHijauTua,
                    onChanged: (v) => setState(() => _setuju = v ?? false),
                  ),
                  const Expanded(
                    child: Padding(
                      padding: EdgeInsets.only(top: 10),
                      child: Text(
                        'Saya menyatakan sampah telah dikeringkan dan dipilah secara mandiri.',
                        style: TextStyle(fontSize: 12.5, color: kGelap),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 10),
            sTombolBesar(
              _mengirim ? 'Mengirim...' : 'Konfirmasi Setoran',
              (_setuju && !_mengirim) ? _konfirmasi : null,
              ikon: _mengirim ? null : Icons.check_circle_rounded,
            ),
          ],
        ),
      ),
    );
  }

  Widget _rincian(IconData ikon, String label, String nilai, {bool hijau = false}) {
    return Container(
      margin: const EdgeInsets.only(bottom: 6),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      decoration: BoxDecoration(color: const Color(0xFFF2F6FA), borderRadius: BorderRadius.circular(14)),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Icon(ikon, size: 18, color: kAbu),
          const SizedBox(width: 10),
          Expanded(flex: 4, child: Text(label, style: const TextStyle(fontSize: 12.5, color: kAbu))),
          Expanded(
            flex: 6,
            child: Text(
              nilai,
              textAlign: TextAlign.right,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w800,
                color: hijau ? kHijauTeks : kGelap,
              ),
            ),
          ),
        ],
      ),
    );
  }
}