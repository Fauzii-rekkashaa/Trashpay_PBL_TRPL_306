import 'dart:io';

import 'package:flutter/material.dart';

// ---------------------------------------------------------------------------
// DATA & WIDGET BERSAMA untuk alur setoran (langkah 2, 3, 4)
// ---------------------------------------------------------------------------
const kHijauTua = Color(0xFF0B6B2B);
const kHijauTeks = Color(0xFF1B7F37);
const kHijauMuda = Color(0xFFA7F0B5);
const kHijauPucat = Color(0xFFDFF7E4);
const kLatar = Color(0xFFF3F8FF);
const kBiruPucat = Color(0xFFE6F3FF);
const kKuningPucat = Color(0xFFFFF1D6);
const kAbu = Color(0xFF5F6B76);
const kGelap = Color(0xFF111827);

String sRupiah(int n) {
  final s = n.toString();
  final buf = StringBuffer();
  for (var i = 0; i < s.length; i++) {
    if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
    buf.write(s[i]);
  }
  return 'Rp$buf';
}

String sTanggal(DateTime d) {
  const hari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
  const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  return '${hari[d.weekday - 1]}, ${d.day} ${bulan[d.month - 1]} ${d.year}';
}

String sBerat(double v) {
  final s = v.toStringAsFixed(1);
  return s.endsWith('.0') ? s.substring(0, s.length - 2) : s;
}

String sUkuran(int bytes) {
  final mb = bytes / (1024 * 1024);
  return '${mb.toStringAsFixed(1)} MB';
}

BoxDecoration sKartu([Color warna = Colors.white]) => BoxDecoration(
      color: warna,
      borderRadius: BorderRadius.circular(22),
      boxShadow: const [
        BoxShadow(color: Color(0x14000000), blurRadius: 10, offset: Offset(0, 3)),
      ],
    );

// ---------------------------------------------------------------------------
// DATA SETORAN (dipakai bersama oleh langkah 2, 3 dan 4)
// ---------------------------------------------------------------------------
class FotoSetoran {
  final String path;
  final int bytes;
  int turns; // putaran 90 derajat (tombol Rotasi)
  FotoSetoran(this.path, this.bytes, [this.turns = 0]);
}

class SetoranDraft {
  int jenisId; // id jenis_sampah di server (0 = data contoh)
  String jenisNama; // contoh: Plastik (Botol PET Bersih)
  String kategoriLabel; // contoh: Kategori Daur Ulang Grade A
  String labelPendek; // contoh: Plastik PET
  int tarifPerKg;

  final List<FotoSetoran> foto = [];
  double beratKg = 4.5;
  String deskripsi = '';
  String catatan = '';
  DateTime tanggal = DateTime.now().add(const Duration(days: 1));
  int kloter = 0;

  SetoranDraft({
    this.jenisId = 0,
    required this.jenisNama,
    required this.tarifPerKg,
    this.kategoriLabel = 'Kategori Daur Ulang',
    this.labelPendek = '',
  });

  int get estimasi => (beratKg * tarifPerKg).round();

  // Perkiraan kasar: 0,47 kg CO2 per kg sampah (hanya untuk tampilan).
  double get co2 => beratKg * 0.47;

  String get namaPendek => labelPendek.isEmpty ? jenisNama : labelPendek;
}

class SlotKloter {
  final String nama;
  final String jam;
  final String info;
  final int nomor; // nomor urut (perkiraan sebelum kirim, nomor asli setelah berhasil)
  final bool penuh;
  final bool disarankan;
  final int jadwalId; // id jadwal_penyetoran di server (0 = data contoh)
  final String tanggal; // Y-m-d
  const SlotKloter(
    this.nama,
    this.jam,
    this.info,
    this.nomor, {
    this.penuh = false,
    this.disarankan = false,
    this.jadwalId = 0,
    this.tanggal = '',
  });
}

/// Slot untuk tanggal yang dipilih. Diisi dari server oleh halaman formulir.
/// Awalnya berisi data contoh supaya halaman lain (mis. status dari beranda) tidak kosong.
List<SlotKloter> kSlots = [
  const SlotKloter('Kloter 1', '08:30 – 09:30', 'Tersedia • Arus antrean lancar', 12, disarankan: true),
  const SlotKloter('Kloter 2', '09:30 – 10:30', 'Tersedia • Sisa 4 kuota warga', 18),
  const SlotKloter('Kloter 3', '10:30 – 11:30', 'Kapasitas penimbangan penuh', 0, penuh: true),
];

// ---------------------------------------------------------------------------
// WIDGET BERSAMA
// ---------------------------------------------------------------------------
class IndikatorLangkah extends StatelessWidget {
  final int aktif; // 1..4
  const IndikatorLangkah({super.key, required this.aktif});

  @override
  Widget build(BuildContext context) {
    final item = <Widget>[];
    for (var i = 1; i <= 4; i++) {
      item.add(_bulat(i));
      if (i < 4) {
        item.add(Expanded(
          child: Container(height: 2, color: i < aktif ? kHijauTua : const Color(0xFFD5DEE6)),
        ));
      }
    }
    return Row(children: item);
  }

  Widget _bulat(int i) {
    final selesai = i < aktif;
    final sekarang = i == aktif;
    return Container(
      width: 30,
      height: 30,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: selesai ? kHijauTua : (sekarang ? Colors.white : const Color(0xFFD5DEE6)),
        border: sekarang ? Border.all(color: kHijauTua, width: 2.5) : null,
      ),
      child: Center(
        child: selesai
            ? const Icon(Icons.check_rounded, size: 18, color: Colors.white)
            : Text(
                '$i',
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                  color: sekarang ? kHijauTua : kAbu,
                ),
              ),
      ),
    );
  }
}

class BarProgres extends StatelessWidget {
  final int langkah;
  const BarProgres({super.key, required this.langkah});

  @override
  Widget build(BuildContext context) {
    final persen = (langkah * 25);
    return Column(
      children: [
        Row(
          children: [
            Text(
              'LANGKAH $langkah DARI 4',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: kHijauTua),
            ),
            const Spacer(),
            Text(
              '$persen% Selesai',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: kAbu),
            ),
          ],
        ),
        const SizedBox(height: 8),
        ClipRRect(
          borderRadius: BorderRadius.circular(6),
          child: LinearProgressIndicator(
            value: persen / 100,
            minHeight: 6,
            backgroundColor: const Color(0xFFD5E6F5),
            color: kHijauTua,
          ),
        ),
        const SizedBox(height: 16),
        IndikatorLangkah(aktif: langkah),
      ],
    );
  }
}

AppBar sAppBar(String judul) => AppBar(
      backgroundColor: kLatar,
      elevation: 0,
      scrolledUnderElevation: 0,
      foregroundColor: kGelap,
      title: Text(judul, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
    );

Widget sTombolBesar(String label, VoidCallback? onTap, {IconData? ikon = Icons.arrow_forward_rounded}) {
  return SizedBox(
    height: 54,
    width: double.infinity,
    child: ElevatedButton(
      onPressed: onTap,
      style: ElevatedButton.styleFrom(
        backgroundColor: kHijauTua,
        foregroundColor: Colors.white,
        disabledBackgroundColor: const Color(0xFFB8C4BB),
        disabledForegroundColor: Colors.white,
        elevation: 0,
        textStyle: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(label),
          if (ikon != null) ...[const SizedBox(width: 8), Icon(ikon, size: 20)],
        ],
      ),
    ),
  );
}

Widget sJudulKartu(IconData ikon, String teks, {Widget? kanan}) {
  return Row(
    children: [
      Icon(ikon, size: 18, color: kHijauTeks),
      const SizedBox(width: 8),
      Expanded(
        child: Text(teks, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: kGelap)),
      ),
      if (kanan != null) kanan,
    ],
  );
}

Widget sFotoKecil(FotoSetoran f, {double ukuran = 64, double radius = 14}) {
  return ClipRRect(
    borderRadius: BorderRadius.circular(radius),
    child: SizedBox(
      width: ukuran,
      height: ukuran,
      child: RotatedBox(
        quarterTurns: f.turns,
        child: Image.file(File(f.path), fit: BoxFit.cover),
      ),
    ),
  );
}

Widget sLencana(String teks,
    {required Color latar, required Color warnaTeks, bool titik = false, IconData? ikon}) {
  return Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
    decoration: BoxDecoration(color: latar, borderRadius: BorderRadius.circular(16)),
    child: Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        if (titik) ...[
          const Icon(Icons.circle, size: 7, color: Color(0xFF6EF0B5)),
          const SizedBox(width: 6),
        ],
        if (ikon != null) ...[
          Icon(ikon, size: 13, color: warnaTeks),
          const SizedBox(width: 4),
        ],
        Text(teks, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: warnaTeks)),
      ],
    ),
  );
}