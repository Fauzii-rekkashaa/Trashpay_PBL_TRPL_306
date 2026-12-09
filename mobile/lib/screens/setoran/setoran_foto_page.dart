import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'setoran_form_page.dart';
import 'setoran_shared.dart';

// ---------------------------------------------------------------------------
// LANGKAH 2: UNGGAH FOTO SAMPAH
// ---------------------------------------------------------------------------
class SetoranFotoPage extends StatefulWidget {
  final SetoranDraft draft;
  const SetoranFotoPage({super.key, required this.draft});

  @override
  State<SetoranFotoPage> createState() => _SetoranFotoPageState();
}

class _SetoranFotoPageState extends State<SetoranFotoPage> {
  final _picker = ImagePicker();
  int _terpilih = 0;

  List<FotoSetoran> get _foto => widget.draft.foto;

  Future<void> _ambil(ImageSource sumber) async {
    if (_foto.length >= 3) {
      _pesan('Maksimal 3 foto.');
      return;
    }
    try {
      final x = await _picker.pickImage(source: sumber, imageQuality: 85, maxWidth: 1600);
      if (x == null) return;
      final bytes = await File(x.path).length();
      if (!mounted) return;
      setState(() {
        _foto.add(FotoSetoran(x.path, bytes));
        _terpilih = _foto.length - 1;
      });
    } catch (e) {
      debugPrint('Gagal mengambil foto: $e');
      if (mounted) _pesan('Tidak bisa membuka ${sumber == ImageSource.camera ? 'kamera' : 'galeri'}.');
    }
  }

  void _hapus() {
    if (_foto.isEmpty) return;
    setState(() {
      _foto.removeAt(_terpilih);
      if (_terpilih >= _foto.length) _terpilih = _foto.isEmpty ? 0 : _foto.length - 1;
    });
  }

  void _pesan(String t) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(t)));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kLatar,
      appBar: sAppBar('Unggah Foto Sampah'),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(20, 4, 20, 24),
          children: [
            const BarProgres(langkah: 2),
            const SizedBox(height: 18),
            _panduan(),
            const SizedBox(height: 16),
            _pratinjau(),
            const SizedBox(height: 14),
            _barisMiniatur(),
            const SizedBox(height: 16),
            _tombolSekunder('Ambil Foto dengan Kamera', Icons.photo_camera_outlined, kHijauMuda, kHijauTua,
                () => _ambil(ImageSource.camera)),
            const SizedBox(height: 10),
            _tombolSekunder('Pilih dari Galeri HP', Icons.photo_library_outlined, const Color(0xFFDCEBF7), kGelap,
                () => _ambil(ImageSource.gallery)),
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: sKartu(),
              child: Row(
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: const BoxDecoration(color: kHijauPucat, shape: BoxShape.circle),
                    child: const Icon(Icons.verified_outlined, color: kHijauTeks),
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Verifikasi Cepat Bank Sampah RT',
                            style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: kGelap)),
                        SizedBox(height: 2),
                        Text('Estimasi insentif dihitung akurat via dokumentasi foto.',
                            style: TextStyle(fontSize: 12, color: kAbu)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 22),
            sTombolBesar(
              'Lanjutkan ke formulir setoran',
              _foto.isEmpty
                  ? null
                  : () => Navigator.of(context).push(
                        MaterialPageRoute(builder: (_) => SetoranFormPage(draft: widget.draft)),
                      ),
            ),
            if (_foto.isEmpty)
              const Padding(
                padding: EdgeInsets.only(top: 8),
                child: Center(
                  child: Text('Tambahkan minimal 1 foto untuk melanjutkan.',
                      style: TextStyle(fontSize: 11.5, color: kAbu)),
                ),
              ),
            const SizedBox(height: 10),
            const Center(
              child: Text(
                'Data Anda terlindungi dalam ekosistem TRASHPAY Plamo Garden.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 11, color: kAbu),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _panduan() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: sKartu(const Color(0xFFEAF6FF)),
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(color: kHijauMuda, borderRadius: BorderRadius.circular(12)),
            child: const Icon(Icons.lightbulb_outline, color: kHijauTua),
          ),
          const SizedBox(width: 12),
          const Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Panduan Foto Sampah',
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: kGelap)),
                SizedBox(height: 2),
                Text('Pastikan sampah terpilah jelas, kering, dan cukup cahaya.',
                    style: TextStyle(fontSize: 12, color: kAbu)),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _pratinjau() {
    final kosong = _foto.isEmpty;
    final f = kosong ? null : _foto[_terpilih];

    return ClipRRect(
      borderRadius: BorderRadius.circular(22),
      child: AspectRatio(
        aspectRatio: 1.3,
        child: Stack(
          fit: StackFit.expand,
          children: [
            if (f == null)
              Container(
                color: const Color(0xFFDCEBF7),
                child: const Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.add_a_photo_outlined, size: 44, color: kAbu),
                    SizedBox(height: 8),
                    Text('Belum ada foto', style: TextStyle(color: kAbu, fontWeight: FontWeight.w700)),
                  ],
                ),
              )
            else
              RotatedBox(
                quarterTurns: f.turns,
                child: Image.file(File(f.path), fit: BoxFit.cover),
              ),
            if (f != null) ...[
              Positioned(
                left: 12,
                top: 12,
                child: sLencana('Foto ${_terpilih + 1} dari ${_foto.length} • ${sUkuran(f.bytes)}',
                    latar: Colors.black.withValues(alpha: 0.55), warnaTeks: Colors.white, titik: true),
              ),
              Positioned(
                right: 12,
                top: 12,
                child: sLencana(widget.draft.namaPendek,
                    latar: kHijauTua, warnaTeks: Colors.white, ikon: Icons.check_circle_outline),
              ),
              Positioned(
                left: 12,
                bottom: 12,
                child: Material(
                  color: Colors.white.withValues(alpha: 0.92),
                  borderRadius: BorderRadius.circular(20),
                  child: InkWell(
                    borderRadius: BorderRadius.circular(20),
                    onTap: () => setState(() => f.turns = (f.turns + 1) % 4),
                    child: const Padding(
                      padding: EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(Icons.rotate_right_rounded, size: 18, color: kGelap),
                          SizedBox(width: 6),
                          Text('Rotasi', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
              Positioned(
                right: 12,
                bottom: 12,
                child: Material(
                  color: const Color(0xFFFFD9D9),
                  shape: const CircleBorder(),
                  child: InkWell(
                    customBorder: const CircleBorder(),
                    onTap: _hapus,
                    child: const Padding(
                      padding: EdgeInsets.all(12),
                      child: Icon(Icons.delete_outline_rounded, size: 20, color: Color(0xFFB42318)),
                    ),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _barisMiniatur() {
    return Row(
      children: [
        for (var i = 0; i < _foto.length; i++) ...[
          GestureDetector(
            onTap: () => setState(() => _terpilih = i),
            child: Container(
              padding: const EdgeInsets.all(2),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: i == _terpilih ? kHijauTua : Colors.transparent, width: 2),
              ),
              child: sFotoKecil(_foto[i], ukuran: 60, radius: 13),
            ),
          ),
          const SizedBox(width: 8),
        ],
        if (_foto.length < 3)
          Container(
            width: 64,
            height: 64,
            decoration: BoxDecoration(color: const Color(0xFFDCEBF7), borderRadius: BorderRadius.circular(14)),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                const Icon(Icons.add_photo_alternate_outlined, color: kHijauTeks),
                Text('${_foto.length} / 3',
                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: kHijauTeks)),
              ],
            ),
          ),
        const SizedBox(width: 12),
        const Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Maksimal 3 Foto', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: kGelap)),
              Text('Sertakan foto label kemasan', style: TextStyle(fontSize: 12, color: kAbu)),
            ],
          ),
        ),
      ],
    );
  }

  Widget _tombolSekunder(String label, IconData ikon, Color latar, Color teks, VoidCallback onTap) {
    return SizedBox(
      height: 54,
      width: double.infinity,
      child: ElevatedButton.icon(
        onPressed: onTap,
        icon: Icon(ikon, size: 20),
        label: Text(label),
        style: ElevatedButton.styleFrom(
          backgroundColor: latar,
          foregroundColor: teks,
          elevation: 0,
          textStyle: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
        ),
      ),
    );
  }
}