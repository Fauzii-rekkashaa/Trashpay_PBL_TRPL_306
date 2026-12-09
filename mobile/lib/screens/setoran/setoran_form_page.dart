import 'package:flutter/material.dart';
import 'setoran_konfirmasi_page.dart';
import 'setoran_shared.dart';

// ---------------------------------------------------------------------------
// LANGKAH 3: FORMULIR SETORAN
// ---------------------------------------------------------------------------
class SetoranFormPage extends StatefulWidget {
  final SetoranDraft draft;
  const SetoranFormPage({super.key, required this.draft});

  @override
  State<SetoranFormPage> createState() => _SetoranFormPageState();
}

class _SetoranFormPageState extends State<SetoranFormPage> {
  late final TextEditingController _deskripsi;
  late final TextEditingController _catatan;

  SetoranDraft get d => widget.draft;

  @override
  void initState() {
    super.initState();
    _deskripsi = TextEditingController(text: d.deskripsi);
    _catatan = TextEditingController(text: d.catatan);
  }

  @override
  void dispose() {
    _deskripsi.dispose();
    _catatan.dispose();
    super.dispose();
  }

  void _ubahBerat(double delta) {
    final baru = (d.beratKg + delta).clamp(0.5, 50.0);
    setState(() => d.beratKg = double.parse(baru.toStringAsFixed(1)));
  }

  Future<void> _pilihTanggal() async {
    final sekarang = DateTime.now();
    final hasil = await showDatePicker(
      context: context,
      initialDate: d.tanggal,
      firstDate: DateTime(sekarang.year, sekarang.month, sekarang.day),
      lastDate: sekarang.add(const Duration(days: 14)),
    );
    if (hasil != null) setState(() => d.tanggal = hasil);
  }

  void _lanjut() {
    d.deskripsi = _deskripsi.text.trim();
    d.catatan = _catatan.text.trim();
    Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => SetoranKonfirmasiPage(draft: d)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kLatar,
      appBar: sAppBar('Formulir Setoran Sampah'),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: sKartu(),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const BarProgres(langkah: 3),
                  const SizedBox(height: 12),
                  const Text(
                    'Lengkapi taksiran berat, jadwal kedatangan, dan catatan penyerahan sampah.',
                    style: TextStyle(fontSize: 12, color: kAbu),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            _kartuJenis(),
            const SizedBox(height: 14),
            _kartuBerat(),
            const SizedBox(height: 14),
            _kartuDeskripsi(),
            const SizedBox(height: 14),
            _kartuMetode(),
            const SizedBox(height: 14),
            _kartuWaktu(),
            const SizedBox(height: 14),
            _kartuCatatan(),
            const SizedBox(height: 14),
            _kartuLampiran(),
            const SizedBox(height: 14),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(color: kHijauPucat, borderRadius: BorderRadius.circular(20)),
              child: Row(
                children: [
                  Container(
                    width: 42,
                    height: 42,
                    decoration: const BoxDecoration(color: kHijauTua, shape: BoxShape.circle),
                    child: const Icon(Icons.eco_outlined, color: Colors.white),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Dukungan Daur Ulang RT 04',
                            style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: kGelap)),
                        const SizedBox(height: 2),
                        Text(
                          'Setoran ini mengurangi jejak karbon lingkungan perumahan sebesar ~${d.co2.toStringAsFixed(1)} kg CO2.',
                          style: const TextStyle(fontSize: 12, color: kAbu),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 18),
            sTombolBesar('Lanjut ke Konfirmasi Setoran', _lanjut),
            const SizedBox(height: 8),
            const Center(
              child: Text(
                'Tunjukkan nomor antrean di loket. Timbangan dihitung ulang dan uang tunai dibayarkan langsung.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 11, color: kAbu),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _kartuJenis() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: sKartu(),
      child: Column(
        children: [
          sJudulKartu(
            Icons.recycling_rounded,
            'Jenis Sampah Terpilih',
            kanan: InkWell(
              onTap: () {
                Navigator.of(context).pop(); // kembali ke langkah 2
                Navigator.of(context).pop(); // kembali ke langkah 1
              },
              child: const Row(
                children: [
                  Text('Ubah', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: kHijauTua)),
                  SizedBox(width: 4),
                  Icon(Icons.edit_outlined, size: 14, color: kHijauTua),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(color: kBiruPucat, borderRadius: BorderRadius.circular(16)),
            child: Row(
              children: [
                Container(
                  width: 46,
                  height: 46,
                  decoration: const BoxDecoration(color: kHijauMuda, shape: BoxShape.circle),
                  child: const Icon(Icons.recycling_rounded, color: kHijauTua),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(d.jenisNama,
                          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: kGelap)),
                      Text(d.kategoriLabel,
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: kHijauTeks)),
                    ],
                  ),
                ),
                const Icon(Icons.verified, color: kHijauTua, size: 22),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuBerat() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: sKartu(),
      child: Column(
        children: [
          sJudulKartu(
            Icons.scale_outlined,
            'Perkiraan Berat',
            kanan: sLencana('${sRupiah(d.tarifPerKg)} / kg', latar: kHijauMuda, warnaTeks: const Color(0xFF0B5A22)),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(color: kBiruPucat, borderRadius: BorderRadius.circular(16)),
            child: Row(
              children: [
                _tombolBulat(Icons.remove_rounded, Colors.white, kGelap, () => _ubahBerat(-0.5)),
                Expanded(
                  child: Column(
                    children: [
                      Text.rich(
                        TextSpan(children: [
                          TextSpan(
                              text: sBerat(d.beratKg),
                              style: const TextStyle(fontSize: 34, fontWeight: FontWeight.w900, color: kGelap)),
                          const TextSpan(
                              text: ' kg',
                              style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: kGelap)),
                        ]),
                      ),
                      const Text('Ketuk tombol untuk atur', style: TextStyle(fontSize: 11, color: kAbu)),
                    ],
                  ),
                ),
                _tombolBulat(Icons.add_rounded, kHijauTua, Colors.white, () => _ubahBerat(0.5)),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(color: kKuningPucat, borderRadius: BorderRadius.circular(16)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      width: 30,
                      height: 30,
                      decoration: const BoxDecoration(color: Color(0xFF3B2A00), shape: BoxShape.circle),
                      child: const Icon(Icons.savings_outlined, size: 16, color: Color(0xFFFFD166)),
                    ),
                    const SizedBox(width: 10),
                    const Text('Estimasi imbalan:', style: TextStyle(fontSize: 13, color: kAbu)),
                    const Spacer(),
                    Text('± ${sRupiah(d.estimasi)}',
                        style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: Color(0xFF8A5A00))),
                  ],
                ),
                const SizedBox(height: 8),
                const Row(
                  children: [
                    Icon(Icons.payments_outlined, size: 14, color: kHijauTeks),
                    SizedBox(width: 6),
                    Expanded(
                      child: Text('Dibayarkan Tunai / Cash saat penimbangan selesai di loket',
                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: kHijauTeks)),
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

  Widget _tombolBulat(IconData ikon, Color latar, Color warna, VoidCallback onTap) {
    return Material(
      color: latar,
      borderRadius: BorderRadius.circular(16),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: SizedBox(width: 56, height: 56, child: Icon(ikon, color: warna, size: 28)),
      ),
    );
  }

  Widget _kartuDeskripsi() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: sKartu(),
      child: Column(
        children: [
          sJudulKartu(
            Icons.description_outlined,
            'Deskripsi Sampah',
            kanan: const Text('Opsional', style: TextStyle(fontSize: 11, color: kAbu)),
          ),
          const SizedBox(height: 10),
          _kolomTeks(_deskripsi, 'Contoh: 3 kantong plastik bening, label sudah dilepas', baris: 3),
        ],
      ),
    );
  }

  Widget _kartuMetode() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: sKartu(),
      child: Column(
        children: [
          sJudulKartu(Icons.storefront_outlined, 'Metode Penyerahan'),
          const SizedBox(height: 10),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(color: kHijauPucat, borderRadius: BorderRadius.circular(16)),
            child: const Row(
              children: [
                Icon(Icons.apartment_rounded, color: kHijauTua, size: 30),
                SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Antar Mandiri / Ambil Antrean di Posko',
                          style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: kGelap)),
                      SizedBox(height: 2),
                      Text('Bank Sampah Plamo Garden, Jl. Angsana No. 1',
                          style: TextStyle(fontSize: 12, color: kAbu)),
                    ],
                  ),
                ),
                Icon(Icons.check_circle, color: kHijauTua),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuWaktu() {
    final slot = kSlots[d.kloter];
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: sKartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          sJudulKartu(
            Icons.schedule_rounded,
            'Waktu Antrean / Kedatangan ke Loket Bank Sampah',
            kanan: sLencana('Wajib Pilih', latar: kHijauMuda, warnaTeks: const Color(0xFF0B5A22)),
          ),
          const SizedBox(height: 12),
          InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: _pilihTanggal,
            child: Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(color: kBiruPucat, borderRadius: BorderRadius.circular(16)),
              child: Row(
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: const BoxDecoration(color: kHijauMuda, shape: BoxShape.circle),
                    child: const Icon(Icons.calendar_month_outlined, color: kHijauTua),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(sTanggal(d.tanggal),
                            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: kGelap)),
                        const Text('Operasional Buka 08.00 - 16.00',
                            style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: kHijauTeks)),
                      ],
                    ),
                  ),
                  const Text('Pilih Tanggal',
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: kAbu)),
                  const Icon(Icons.keyboard_arrow_down_rounded, color: kAbu),
                ],
              ),
            ),
          ),
          const SizedBox(height: 14),
          const Text('PILIH SLOT KLOTER KEDATANGAN',
              style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, letterSpacing: 0.5, color: kAbu)),
          const SizedBox(height: 8),
          for (var i = 0; i < kSlots.length; i++) ...[
            _slotTile(i),
            const SizedBox(height: 10),
          ],
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(color: kKuningPucat, borderRadius: BorderRadius.circular(16)),
            child: Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: const BoxDecoration(color: Color(0xFFFFE3A3), shape: BoxShape.circle),
                  child: const Icon(Icons.timer_outlined, color: Color(0xFF8A5A00)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text('Estimasi Antrean Anda:', style: TextStyle(fontSize: 11, color: kAbu)),
                      Text.rich(
                        TextSpan(children: [
                          TextSpan(
                              text: 'Nomor Urut #${slot.nomor} ',
                              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: kGelap)),
                          const TextSpan(
                              text: '(± 5 menit pelayanan)',
                              style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF8A5A00))),
                        ]),
                      ),
                    ],
                  ),
                ),
                const Icon(Icons.check_circle_outline, color: kHijauTeks),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _slotTile(int i) {
    final s = kSlots[i];
    final pilih = d.kloter == i && !s.penuh;

    if (s.penuh) {
      return Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(color: const Color(0xFFEDF1F4), borderRadius: BorderRadius.circular(16)),
        child: Row(
          children: [
            const Icon(Icons.cancel_outlined, color: kAbu),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('${s.nama} · ${s.jam}',
                      style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w800,
                          color: kAbu,
                          decoration: TextDecoration.lineThrough)),
                  Text(s.info, style: const TextStyle(fontSize: 11.5, color: kAbu)),
                ],
              ),
            ),
            sLencana('Penuh', latar: const Color(0xFFDDE6EE), warnaTeks: kAbu),
          ],
        ),
      );
    }

    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: () => setState(() => d.kloter = i),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: pilih ? kHijauPucat : kBiruPucat,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: pilih ? kHijauTua : Colors.transparent, width: 2),
        ),
        child: Row(
          children: [
            Icon(pilih ? Icons.check_circle : Icons.circle_outlined, color: pilih ? kHijauTua : kAbu),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Flexible(
                        child: Text('${s.nama} · ${s.jam}',
                            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: kGelap)),
                      ),
                      if (s.disarankan) ...[
                        const SizedBox(width: 6),
                        sLencana('Disarankan', latar: kHijauTua, warnaTeks: Colors.white),
                      ],
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text(s.info, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: kHijauTeks)),
                ],
              ),
            ),
            Icon(pilih ? Icons.radio_button_checked : Icons.radio_button_unchecked,
                color: pilih ? kHijauTua : const Color(0xFFB8C4CC)),
          ],
        ),
      ),
    );
  }

  Widget _kartuCatatan() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: sKartu(),
      child: Column(
        children: [
          sJudulKartu(Icons.chat_bubble_outline_rounded, 'Catatan untuk Petugas Loket'),
          const SizedBox(height: 10),
          _kolomTeks(_catatan, 'Catatan khusus untuk petugas loket (opsional)'),
        ],
      ),
    );
  }

  Widget _kolomTeks(TextEditingController c, String hint, {int baris = 1}) {
    return TextField(
      controller: c,
      minLines: baris,
      maxLines: baris == 1 ? 2 : baris + 1,
      style: const TextStyle(fontSize: 14, color: kGelap),
      decoration: InputDecoration(
        hintText: hint,
        hintStyle: const TextStyle(fontSize: 13, color: kAbu),
        filled: true,
        fillColor: kBiruPucat,
        contentPadding: const EdgeInsets.all(14),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
      ),
    );
  }

  Widget _kartuLampiran() {
    final f = d.foto.isEmpty ? null : d.foto.first;
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: sKartu(),
      child: Column(
        children: [
          sJudulKartu(
            Icons.photo_camera_outlined,
            'Lampiran Foto Sampah',
            kanan: Text('${d.foto.length}/3 Foto',
                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: kHijauTeks)),
          ),
          const SizedBox(height: 10),
          InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: () => Navigator.of(context).pop(),
            child: Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: kBiruPucat, borderRadius: BorderRadius.circular(16)),
              child: Row(
                children: [
                  if (f != null) sFotoKecil(f, ukuran: 64, radius: 12),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('${d.foto.length} Foto Terlampir',
                            style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: kGelap)),
                        if (f != null)
                          Text(sUkuran(f.bytes),
                              style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: kHijauTeks)),
                        const Text('Klik untuk mengganti foto', style: TextStyle(fontSize: 11, color: kAbu)),
                      ],
                    ),
                  ),
                  const Icon(Icons.chevron_right_rounded, color: kAbu),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}