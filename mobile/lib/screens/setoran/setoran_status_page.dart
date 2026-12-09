import 'package:flutter/material.dart';
import 'setoran_shared.dart';

// ---------------------------------------------------------------------------
// STATUS ANTREAN (W-11)
// ---------------------------------------------------------------------------
class SetoranStatusPage extends StatefulWidget {
  /// Kosong = dibuka dari beranda (pakai data contoh).
  final SetoranDraft? draft;
  const SetoranStatusPage({super.key, this.draft});

  @override
  State<SetoranStatusPage> createState() => _SetoranStatusPageState();
}

class _SetoranStatusPageState extends State<SetoranStatusPage> {
  final DateTime _dibuat = DateTime.now();

  SetoranDraft get d =>
      widget.draft ??
      SetoranDraft(
        jenisNama: 'Plastik (Botol PET Bersih)',
        tarifPerKg: 4000,
        kategoriLabel: 'Plastik PET',
        labelPendek: 'Plastik PET',
      );

  SlotKloter get _slot => kSlots[d.kloter];

  String get _nomor => 'A-${_slot.nomor.toString().padLeft(3, '0')}';
  String get _dilayani => 'A-${(_slot.nomor - 1).clamp(0, 999).toString().padLeft(3, '0')}';
  String get _kodeTiket => 'TP-${_dibuat.year}-0582-A${_slot.nomor.toString().padLeft(3, '0')}';
  String get _jam =>
      '${_dibuat.hour.toString().padLeft(2, '0')}:${_dibuat.minute.toString().padLeft(2, '0')} WIB';

  void _segera(String fitur) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('$fitur segera hadir'), duration: const Duration(seconds: 1)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kLatar,
      appBar: sAppBar('Status Antrean'),
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: ListView(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
                children: [
                  _kartuTiket(),
                  const SizedBox(height: 14),
                  _kartuAntrean(),
                  const SizedBox(height: 14),
                  _kartuProgres(),
                  const SizedBox(height: 14),
                  _kartuPanduan(),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 10),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  SizedBox(
                    width: double.infinity,
                    height: 54,
                    child: ElevatedButton.icon(
                      onPressed: () => _segera('WhatsApp petugas'),
                      icon: const Icon(Icons.chat_outlined, size: 20),
                      label: const Text('WhatsApp Petugas Loket & Antrean Posko'),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: kHijauTua,
                        foregroundColor: Colors.white,
                        elevation: 0,
                        textStyle: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  const Text(
                    'Layanan bantuan TRASHPAY Plamo Garden (RT 04 / RW 08)\n• 08:00 - 17:00',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 11, height: 1.4, color: kAbu),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ---------------- KARTU TIKET ----------------
  Widget _kartuTiket() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: sKartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('TIKET PENJEMPUTAN',
                        style: TextStyle(
                            fontSize: 10.5, letterSpacing: 0.6, fontWeight: FontWeight.w700, color: kAbu)),
                    const SizedBox(height: 4),
                    FittedBox(
                      fit: BoxFit.scaleDown,
                      alignment: Alignment.centerLeft,
                      child: Text('#$_kodeTiket',
                          style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: kGelap)),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              sLencana(d.namaPendek,
                  latar: kHijauMuda, warnaTeks: const Color(0xFF0B5A22), ikon: Icons.recycling_rounded),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(sBerat(d.beratKg),
                  style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w900, color: kHijauTua)),
              const SizedBox(width: 4),
              const Padding(
                padding: EdgeInsets.only(bottom: 4),
                child: Text('kg estimasi', style: TextStyle(fontSize: 13, color: kAbu)),
              ),
              const Spacer(),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  const Text('Perkiraan Insentif', style: TextStyle(fontSize: 11.5, color: kAbu)),
                  Text('+${sRupiah(d.estimasi)}',
                      style: const TextStyle(
                          fontSize: 18, fontWeight: FontWeight.w900, color: Color(0xFF7A5A00))),
                ],
              ),
            ],
          ),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(color: const Color(0xFFE6F3FF), borderRadius: BorderRadius.circular(14)),
            child: Row(
              children: [
                Container(
                  width: 42,
                  height: 42,
                  decoration: const BoxDecoration(color: Color(0xFF6FD08C), shape: BoxShape.circle),
                  child: const Icon(Icons.scale_outlined, color: kHijauTua),
                ),
                const SizedBox(width: 12),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('STATUS TERKINI',
                          style: TextStyle(
                              fontSize: 10, letterSpacing: 0.5, fontWeight: FontWeight.w800, color: kHijauTua)),
                      SizedBox(height: 2),
                      Text('Sedang Menunggu Giliran di Loket',
                          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: kGelap)),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ---------------- KARTU ANTREAN ----------------
  Widget _kartuAntrean() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: sKartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('NOMOR ANTREAN ANDA',
                        style: TextStyle(
                            fontSize: 10.5, letterSpacing: 0.6, fontWeight: FontWeight.w700, color: kAbu)),
                    const SizedBox(height: 6),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        Text(_nomor,
                            style: const TextStyle(
                                fontSize: 38, fontWeight: FontWeight.w900, color: kHijauTua, height: 1.1)),
                        const SizedBox(width: 10),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                          decoration: BoxDecoration(
                              color: const Color(0xFFA6F2B0), borderRadius: BorderRadius.circular(16)),
                          child: const Text('1 Antrean\nLagi',
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                  fontSize: 10.5, height: 1.2, fontWeight: FontWeight.w800, color: kHijauTua)),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                decoration: BoxDecoration(color: const Color(0xFFE6F3FF), borderRadius: BorderRadius.circular(12)),
                child: const Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text('Tujuan Loket', style: TextStyle(fontSize: 10, color: kAbu)),
                    SizedBox(height: 2),
                    Text('Loket 1 • Kasir &\nTimbang',
                        textAlign: TextAlign.right,
                        style: TextStyle(
                            fontSize: 11.5, height: 1.25, fontWeight: FontWeight.w800, color: Color(0xFF0B5A8A))),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          const Divider(height: 1),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(color: const Color(0xFFEAF6FB), borderRadius: BorderRadius.circular(16)),
            child: Column(
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Icon(Icons.campaign_outlined, size: 18, color: Color(0xFF8A5A00)),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text('Sedang Dilayani: $_dilayani\n(Loket 1)',
                          style: const TextStyle(
                              fontSize: 13, height: 1.3, fontWeight: FontWeight.w800, color: kGelap)),
                    ),
                    const SizedBox(width: 8),
                    const Text('Estimasi ~3\nmnt',
                        textAlign: TextAlign.right,
                        style: TextStyle(fontSize: 11, height: 1.25, fontWeight: FontWeight.w700, color: kAbu)),
                  ],
                ),
                const SizedBox(height: 10),
                const Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Icon(Icons.location_on_outlined, size: 18, color: kAbu),
                    SizedBox(width: 8),
                    Expanded(
                      child: Text('Posko Bank Sampah Plamo Garden (RT 04 / RW 08)',
                          style: TextStyle(fontSize: 12.5, height: 1.35, color: kGelap)),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Stack(
                children: [
                  const CircleAvatar(
                    radius: 22,
                    backgroundColor: Color(0xFFDCEEF7),
                    child: Icon(Icons.person, color: kHijauTua),
                  ),
                  Positioned(
                    right: 0,
                    bottom: 0,
                    child: Container(
                      width: 12,
                      height: 12,
                      decoration: BoxDecoration(
                        color: kHijauTua,
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.white, width: 2),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Pak Bambang',
                        style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: kGelap)),
                    Text('Petugas Loket 1', style: TextStyle(fontSize: 12, color: kAbu)),
                  ],
                ),
              ),
              TextButton.icon(
                onPressed: () => _segera('Chat petugas'),
                icon: const Icon(Icons.chat_bubble_outline_rounded, size: 15),
                label: const Text('Chat Petugas'),
                style: TextButton.styleFrom(
                  backgroundColor: const Color(0xFFA6F2B0),
                  foregroundColor: kHijauTua,
                  textStyle: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800),
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // ---------------- KARTU PROGRES ----------------
  Widget _kartuProgres() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: sKartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Expanded(
                child: Text('Progres Penanganan',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: kGelap)),
              ),
              sLencana('Tahap 2 dari 5', latar: kHijauMuda, warnaTeks: const Color(0xFF0B5A22)),
            ],
          ),
          const SizedBox(height: 18),
          _langkah(
            status: 2,
            judul: 'Pengajuan Antrean Diterima',
            isi: 'Nomor antrean dan jenis sampah tercatat di sistem TRASHPAY',
            info: _jam,
          ),
          _langkah(
            status: 1,
            judul: 'Menunggu Giliran di Loket',
            isi: 'Silakan menuju meja pendaftaran posko RT 04 / RW 08',
            info: 'Sedang Berjalan',
          ),
          _langkah(
            status: 0,
            judul: 'Penimbangan di Posko',
            isi: 'Penimbangan akurat jenis ${d.namaPendek.toLowerCase()} oleh petugas',
            info: 'Menunggu',
          ),
          _langkah(
            status: 0,
            judul: 'Verifikasi Hasil Timbang',
            isi: 'Pencatatan nota timbangan & total insentif',
            info: 'Menunggu',
          ),
          _langkah(
            status: 0,
            judul: 'Pembayaran Tunai Selesai',
            isi: 'Penerimaan saldo / tunai langsung di kasir posko',
            info: 'Menunggu',
            terakhir: true,
          ),
        ],
      ),
    );
  }

  /// status: 0 = menunggu, 1 = sedang berjalan, 2 = selesai
  Widget _langkah({
    required int status,
    required String judul,
    required String isi,
    required String info,
    bool terakhir = false,
  }) {
    final Widget bulat;
    if (status == 2) {
      bulat = Container(
        width: 36,
        height: 36,
        decoration: const BoxDecoration(color: kHijauTua, shape: BoxShape.circle),
        child: const Icon(Icons.check_rounded, color: Colors.white, size: 20),
      );
    } else if (status == 1) {
      bulat = Container(
        width: 36,
        height: 36,
        decoration: BoxDecoration(
          color: kHijauMuda,
          shape: BoxShape.circle,
          border: Border.all(color: kHijauTua, width: 2),
        ),
        child: const Icon(Icons.sync_rounded, color: kHijauTua, size: 20),
      );
    } else {
      bulat = Container(
        width: 36,
        height: 36,
        decoration: const BoxDecoration(color: Color(0xFFE3EEF5), shape: BoxShape.circle),
        child: Center(
          child: Container(
            width: 10,
            height: 10,
            decoration: const BoxDecoration(color: Color(0xFF6B7B80), shape: BoxShape.circle),
          ),
        ),
      );
    }

    final aktif = status >= 1;
    final warnaJudul = status == 1 ? kHijauTua : (status == 2 ? kGelap : kAbu);

    final Widget infoWidget;
    if (status == 1) {
      infoWidget = Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
        decoration: BoxDecoration(color: kHijauMuda, borderRadius: BorderRadius.circular(10)),
        child: Text(info,
            style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFF0B5A22))),
      );
    } else {
      infoWidget = Text(info,
          style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: kAbu));
    }

    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          SizedBox(
            width: 36,
            child: Column(
              children: [
                bulat,
                if (!terakhir)
                  Expanded(
                    child: Container(
                      width: 2,
                      margin: const EdgeInsets.symmetric(vertical: 2),
                      color: status == 2 ? kHijauTua : const Color(0xFFD5E3EC),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Padding(
              padding: EdgeInsets.only(bottom: terakhir ? 0 : 18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Text(judul,
                            style: TextStyle(
                                fontSize: 14,
                                height: 1.25,
                                fontWeight: aktif ? FontWeight.w800 : FontWeight.w700,
                                color: warnaJudul)),
                      ),
                      const SizedBox(width: 8),
                      infoWidget,
                    ],
                  ),
                  const SizedBox(height: 3),
                  Text(isi,
                      style: TextStyle(fontSize: 12.5, height: 1.4, color: aktif ? kGelap : kAbu)),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ---------------- KARTU PANDUAN ----------------
  Widget _kartuPanduan() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: sKartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Row(
            children: [
              Icon(Icons.info_outline_rounded, color: kAbu),
              SizedBox(width: 8),
              Text('Panduan Status Setoran',
                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w900, color: kGelap)),
            ],
          ),
          const SizedBox(height: 12),
          _panduan(const Color(0xFFFFC107), 'Menunggu:', 'Dalam antrean konfirmasi loket'),
          _panduan(kHijauTua, 'Proses Timbang:', 'Sedang ditimbang di posko'),
          _panduan(const Color(0xFF9BF5A0), 'Selesai:', 'Pembayaran tunai telah diserahkan'),
          _panduan(const Color(0xFFC62828), 'Batal / Ditolak:', 'Sampah tidak sesuai kriteria'),
        ],
      ),
    );
  }

  Widget _panduan(Color warna, String judul, String isi) {
    return Container(
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      decoration: BoxDecoration(color: const Color(0xFFEAF4FA), borderRadius: BorderRadius.circular(12)),
      child: Row(
        children: [
          Container(width: 12, height: 12, decoration: BoxDecoration(color: warna, shape: BoxShape.circle)),
          const SizedBox(width: 10),
          Expanded(
            child: Text.rich(
              TextSpan(
                children: [
                  TextSpan(text: '$judul ', style: const TextStyle(fontWeight: FontWeight.w800)),
                  TextSpan(text: isi),
                ],
              ),
              style: const TextStyle(fontSize: 12.5, color: kGelap),
            ),
          ),
        ],
      ),
    );
  }
}