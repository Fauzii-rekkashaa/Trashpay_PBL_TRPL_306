import 'package:flutter/material.dart';
import '../auth/auth_shared_widgets.dart';
import '../notifikasi/notifikasi_page.dart';

// ---------------------------------------------------------------------------
// TAB EDUKASI (W-16)
// ---------------------------------------------------------------------------
const _kKategori = [
  'Semua Kategori',
  'Plastik & PET',
  'Kertas & Karton',
  'Logam & Kaleng',
  'Minyak Jelantah',
  'Organik',
];

const _kCokelatTua = Color(0xFF6B4A0F);
const _kCokelat = Color(0xFF8A5A00);

class _Modul {
  final String judul;
  final String deskripsi;
  final int artikel;
  final IconData ikon;
  final Color warna;
  final Color latar;
  final String kategori; // '' = hanya tampil di "Semua Kategori"
  const _Modul(this.judul, this.deskripsi, this.artikel, this.ikon, this.warna, this.latar, this.kategori);
}

class _ItemSampah {
  final String nama;
  final String ket;
  final String harga; // kosong untuk sampah residu
  final String satuan;
  final String label; // contoh: Populer, Tinggi
  final IconData ikon;
  final Color warna;
  final Color latar;
  final String kategori;
  const _ItemSampah(this.nama, this.ket, this.harga, this.satuan, this.label, this.ikon, this.warna, this.latar,
      this.kategori);
}

// TODO: ganti dengan data dari API (daftar artikel & harga) kalau backend-nya sudah siap.
const _kModul = [
  _Modul('Plastik & Botol', 'Beda kode PET 1, HDPE 2, hingga trik copot...', 8, Icons.recycling_rounded,
      Color(0xFF1565C0), Color(0xFFDDE9FF), 'Plastik & PET'),
  _Modul('Kertas & Kardus', 'Simpan bebas lembap, lepas isolasi plastik &...', 5, Icons.description_outlined,
      Color(0xFFB26A00), Color(0xFFFFEFC9), 'Kertas & Karton'),
  _Modul('Logam & Kaleng', 'Klasifikasi kaleng biskuit, aluminium can, dan...', 4, Icons.hardware_outlined,
      Color(0xFF7B3FBF), Color(0xFFF0E1FF), 'Logam & Kaleng'),
  _Modul('Minyak Jelantah', 'Cegah pipa mampet & saluran drainase...', 3, Icons.water_drop_outlined,
      Color(0xFFD9591A), Color(0xFFFFE5D6), 'Minyak Jelantah'),
  _Modul('Kompos & Organik', 'Metode Keranjang Takakura & Lubang...', 6, Icons.eco_outlined,
      Color(0xFF1B7F4B), Color(0xFFD4F5E2), 'Organik'),
  _Modul('Ekonomi Sirkular', 'Konversi sampah rumah tangga menjadi saldo...', 4, Icons.currency_exchange_rounded,
      Color(0xFF0B7A8A), Color(0xFFD2F3F8), ''),
];

const _kDiterima = [
  _ItemSampah('Botol PET Bening', 'Bilas bersih, tanpa label & remas pipih', 'Rp 3.500', '/ kg', 'Populer',
      Icons.local_drink_outlined, Color(0xFF1B7F4B), Color(0xFFE9F8EF), 'Plastik & PET'),
  _ItemSampah('Kardus & Karton Cokelat', 'Kering, tidak berminyak, dilipat rapi', 'Rp 2.200', '/ kg', '',
      Icons.inventory_2_outlined, Color(0xFFB26A00), Color(0xFFFFF6E0), 'Kertas & Karton'),
  _ItemSampah('Minyak Jelantah (UCO)', 'Disaring jernih, simpan dalam jerigen', 'Rp 6.500', '/ liter', 'Tinggi',
      Icons.water_drop_outlined, Color(0xFFD9591A), Color(0xFFFFF1DC), 'Minyak Jelantah'),
  _ItemSampah('Kaleng Aluminium & Seng', 'Kosongkan isi, bilas & tekan gepeng', 'Rp 12.000', '/ kg', '',
      Icons.hardware_outlined, Color(0xFF3F5FBF), Color(0xFFEAF0FF), 'Logam & Kaleng'),
];

const _kResidu = [
  _ItemSampah('Plastik Kresek Kotor', 'Berminyak atau bercampur sisa makanan', '', '', 'Ditolak',
      Icons.shopping_bag_outlined, Color(0xFFC62828), Color(0xFFFFEDED), 'Plastik & PET'),
  _ItemSampah('Styrofoam Bekas Makanan', 'Sulit didaur ulang & mudah hancur', '', '', 'Ditolak',
      Icons.fastfood_outlined, Color(0xFFC62828), Color(0xFFFFEDED), 'Plastik & PET'),
  _ItemSampah('Kertas Tisu & Berminyak', 'Sudah terkontaminasi, tidak bisa diolah', '', '', 'Ditolak',
      Icons.receipt_outlined, Color(0xFFC62828), Color(0xFFFFEDED), 'Kertas & Karton'),
  _ItemSampah('Sisa Makanan Basah', 'Olah jadi kompos, jangan dicampur', '', '', 'Ditolak',
      Icons.set_meal_outlined, Color(0xFFC62828), Color(0xFFFFEDED), 'Organik'),
];

const _kAturan = [
  ('Pilah Berdasarkan Kategori', 'Pisahkan kardus, botol plastik, kaleng seng, dan jelantah ke kantong masing-masing.'),
  ('Bilas & Keringkan Singkat', 'Siram bekas minuman manis/susu dengan air bersih, tiriskan agar tidak memicu semut.'),
  ('Padatkan & Ringkas Volume', 'Pipihkan botol plastik dan lipat kardus cokelat agar mudah diikat dan hemat wadah simpan.'),
  ('Setor & Nikmati Saldo Instan', 'Bawa ke Posko Bank Sampah Plamo Garden tiap Sabtu pagi atau gunakan layanan jemput kurir.'),
];

class EdukasiTab extends StatefulWidget {
  const EdukasiTab({super.key});

  @override
  State<EdukasiTab> createState() => _EdukasiTabState();
}

class _EdukasiTabState extends State<EdukasiTab> {
  final TextEditingController _cariCtrl = TextEditingController();
  String _cari = '';
  int _kategori = 0;
  bool _tabDiterima = true;
  bool _terdaftar = false;

  @override
  void dispose() {
    _cariCtrl.dispose();
    super.dispose();
  }

  bool _cocok(String teks, String kategori) {
    final q = _cari.trim().toLowerCase();
    final okKat = _kategori == 0 || kategori == _kKategori[_kategori];
    final okCari = q.isEmpty || teks.toLowerCase().contains(q);
    return okKat && okCari;
  }

  void _reset() {
    _cariCtrl.clear();
    setState(() {
      _cari = '';
      _kategori = 0;
    });
    FocusScope.of(context).unfocus();
  }

  void _segera(String fitur) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('$fitur segera hadir'), duration: const Duration(seconds: 1)),
    );
  }

  void _bukaNotifikasi() {
    Navigator.of(context).push(MaterialPageRoute(builder: (_) => const NotifikasiPage()));
  }

  @override
  Widget build(BuildContext context) {
    final modul = _kModul.where((m) => _cocok('${m.judul} ${m.deskripsi}', m.kategori)).toList();
    final daftarCek = (_tabDiterima ? _kDiterima : _kResidu)
        .where((i) => _cocok('${i.nama} ${i.ket}', i.kategori))
        .toList();

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
      keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _topBar(),
          const SizedBox(height: 14),
          _pencarian(),
          const SizedBox(height: 12),
          _chipKategori(),
          const SizedBox(height: 14),
          _artikelUtama(),
          const SizedBox(height: 16),
          _cekSampah(daftarCek),
          const SizedBox(height: 22),
          _judulBagian('Eksplor Modul Pemilahan', kanan: '30 Panduan Lengkap'),
          const SizedBox(height: 12),
          _gridModul(modul),
          const SizedBox(height: 18),
          _kuis(),
          const SizedBox(height: 22),
          _aturanEmas(),
          const SizedBox(height: 22),
          _judulBagian('Agenda & Workshop Warga', lencana: 'Komunitas RW 08'),
          const SizedBox(height: 12),
          _agenda(),
          const SizedBox(height: 16),
          _tanya(),
        ],
      ),
    );
  }

  // ---------------- TOP BAR ----------------
  Widget _topBar() {
    return Row(
      children: [
        const Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('TrashPay',
                  style: TextStyle(fontSize: 24, fontWeight: FontWeight.w900, color: kDarkGreen, height: 1.1)),
              Text('Edukasi', style: TextStyle(fontSize: 12.5, color: kTextGray)),
            ],
          ),
        ),
        IconButton(
          onPressed: _bukaNotifikasi,
          icon: const Icon(Icons.notifications_none_rounded, color: kTextDark),
        ),
        const SizedBox(width: 4),
        const CircleAvatar(
          radius: 20,
          backgroundColor: Color(0xFFD4F5E2),
          child: Icon(Icons.person, color: kDarkGreen),
        ),
      ],
    );
  }

  // ---------------- PENCARIAN ----------------
  Widget _pencarian() {
    return Container(
      padding: const EdgeInsets.all(10),
      decoration: BoxDecoration(color: const Color(0xFFEAF1FB), borderRadius: BorderRadius.circular(20)),
      child: Row(
        children: [
          const Padding(
            padding: EdgeInsets.symmetric(horizontal: 6),
            child: Icon(Icons.search_rounded, color: kTextGray),
          ),
          Expanded(
            child: TextField(
              controller: _cariCtrl,
              onChanged: (v) => setState(() => _cari = v),
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                hintText: 'Cari jenis sampah, cara pilah, tips daur ulang',
                hintStyle: const TextStyle(fontSize: 13, color: kTextGray),
                filled: true,
                fillColor: Colors.white,
                isDense: true,
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: const BorderSide(color: Color(0xFFDCE3EC)),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: const BorderSide(color: Color(0xFFDCE3EC)),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: const BorderSide(color: kDarkGreen),
                ),
              ),
            ),
          ),
          IconButton(
            tooltip: 'Reset pencarian & filter',
            onPressed: _reset,
            icon: const Icon(Icons.tune_rounded, color: kTextDark),
          ),
        ],
      ),
    );
  }

  Widget _chipKategori() {
    return SizedBox(
      height: 44,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: _kKategori.length,
        separatorBuilder: (context, i) => const SizedBox(width: 10),
        itemBuilder: (context, i) {
          final aktif = i == _kategori;
          return InkWell(
            borderRadius: BorderRadius.circular(22),
            onTap: () => setState(() => _kategori = i),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 18),
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: aktif ? kDarkGreen : const Color(0xFFE3EAF3),
                borderRadius: BorderRadius.circular(22),
              ),
              child: Text(_kKategori[i],
                  style: TextStyle(
                      fontSize: 13.5, fontWeight: FontWeight.w700, color: aktif ? Colors.white : kTextDark)),
            ),
          );
        },
      ),
    );
  }

  // ---------------- ARTIKEL UTAMA ----------------
  Widget _artikelUtama() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: _kartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(16),
            child: Container(
              height: 160,
              width: double.infinity,
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  colors: [Color(0xFF6C8F67), Color(0xFF2F4A33)],
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                ),
              ),
              child: Stack(
                children: [
                  Positioned(
                    top: 12,
                    left: 12,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                          color: Colors.black.withValues(alpha: 0.35), borderRadius: BorderRadius.circular(16)),
                      child: const Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(Icons.verified_outlined, size: 14, color: Colors.white),
                          SizedBox(width: 6),
                          Text('Wajib Baca Warga • 3 Menit Baca',
                              style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Colors.white)),
                        ],
                      ),
                    ),
                  ),
                  Positioned(
                    left: 0,
                    right: 0,
                    bottom: 36,
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: const [
                        _TongSampah(warna: Color(0xFF2E9E5B), ikon: Icons.eco_rounded),
                        SizedBox(width: 10),
                        _TongSampah(warna: Color(0xFFE0A800), ikon: Icons.recycling_rounded),
                        SizedBox(width: 10),
                        _TongSampah(warna: Color(0xFFD64545), ikon: Icons.warning_amber_rounded),
                      ],
                    ),
                  ),
                  const Positioned(
                    left: 12,
                    right: 12,
                    bottom: 10,
                    child: Text('SORT YOUR WASTE FOR A GREENER FUTURE',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                            fontSize: 11.5, letterSpacing: 0.8, fontWeight: FontWeight.w800, color: Colors.white)),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 14),
          const Row(
            children: [
              Icon(Icons.lightbulb_outline, size: 18, color: kDarkGreen),
              SizedBox(width: 6),
              Text('Tips Pemilahan 3R Bank Sampah',
                  style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: kDarkGreen)),
            ],
          ),
          const SizedBox(height: 8),
          const Text('Kenapa Sampah Harus Bersih & Kering Sebelum Disetor?',
              style: TextStyle(fontSize: 21, height: 1.25, fontWeight: FontWeight.w900, color: kTextDark)),
          const SizedBox(height: 10),
          const Text(
            'Sampah basah atau berlumur minyak rentan berjamur dan ditolak mitra daur ulang, atau harga timbangannya susut hingga 50%. Terapkan metode bilas cepat & keringkan agar nilai setor Anda maksimal!',
            style: TextStyle(fontSize: 13.5, height: 1.5, color: kTextGray),
          ),
          const SizedBox(height: 14),
          SizedBox(
            height: 50,
            child: ElevatedButton(
              onPressed: () => _segera('Panduan lengkap'),
              style: ElevatedButton.styleFrom(
                backgroundColor: kDarkGreen,
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              ),
              child: const Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text('Buka Panduan Lengkap', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                  SizedBox(width: 8),
                  Icon(Icons.arrow_forward_rounded, size: 18),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ---------------- CEK SAMPAH SAYA ----------------
  Widget _cekSampah(List<_ItemSampah> daftar) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: _kartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(color: const Color(0xFFDDE9FF), borderRadius: BorderRadius.circular(12)),
                child: const Icon(Icons.fact_check_outlined, color: kLinkBlue),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Cek Sampah Saya',
                        style: TextStyle(fontSize: 17, fontWeight: FontWeight.w900, color: kTextDark)),
                    Text('Diterima Bernilai Saldo vs Sampah Residu',
                        style: TextStyle(fontSize: 12, height: 1.3, color: kTextGray)),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                decoration: BoxDecoration(color: const Color(0xFFDDE9FF), borderRadius: BorderRadius.circular(14)),
                child: const Text('Batam\nCentre',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 11.5, height: 1.2, fontWeight: FontWeight.w800, color: kLinkBlue)),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(5),
            decoration: BoxDecoration(color: const Color(0xFFEAF1FB), borderRadius: BorderRadius.circular(16)),
            child: Row(
              children: [
                _tombolTab('Diterima (Bernilai)', Icons.check_circle_outline, _tabDiterima, () {
                  setState(() => _tabDiterima = true);
                }),
                _tombolTab('Residu (Ditolak)', Icons.highlight_off_rounded, !_tabDiterima, () {
                  setState(() => _tabDiterima = false);
                }),
              ],
            ),
          ),
          const SizedBox(height: 12),
          if (daftar.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 22),
              child: Center(
                child: Text('Tidak ada yang cocok dengan pencarianmu.',
                    style: TextStyle(fontSize: 13, color: kTextGray)),
              ),
            )
          else
            for (final i in daftar) _barisSampah(i),
        ],
      ),
    );
  }

  Widget _tombolTab(String teks, IconData ikon, bool aktif, VoidCallback onTap) {
    return Expanded(
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 12),
          decoration: BoxDecoration(
            color: aktif ? Colors.white : Colors.transparent,
            borderRadius: BorderRadius.circular(12),
            boxShadow: aktif
                ? [BoxShadow(color: Colors.black.withValues(alpha: 0.06), blurRadius: 6, offset: const Offset(0, 2))]
                : null,
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(ikon, size: 16, color: aktif ? kDarkGreen : kTextGray),
              const SizedBox(width: 6),
              Flexible(
                child: Text(teks,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                        fontSize: 12.5, fontWeight: FontWeight.w800, color: aktif ? kDarkGreen : kTextGray)),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _barisSampah(_ItemSampah i) {
    final ada = i.harga.isNotEmpty;
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: i.latar,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: i.warna.withValues(alpha: 0.18)),
      ),
      child: Row(
        children: [
          Container(
            width: 46,
            height: 46,
            decoration: BoxDecoration(color: i.warna.withValues(alpha: 0.15), borderRadius: BorderRadius.circular(12)),
            child: Icon(i.ikon, color: i.warna),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    Text(i.nama,
                        style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: kTextDark)),
                    if (i.label.isNotEmpty)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                        decoration: BoxDecoration(color: i.warna, borderRadius: BorderRadius.circular(8)),
                        child: Text(i.label,
                            style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Colors.white)),
                      ),
                  ],
                ),
                const SizedBox(height: 3),
                Text(i.ket,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 12, height: 1.3, color: kTextGray)),
              ],
            ),
          ),
          if (ada) ...[
            const SizedBox(width: 8),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(i.harga, style: TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: i.warna)),
                Text(i.satuan, style: const TextStyle(fontSize: 11, color: kTextGray)),
              ],
            ),
          ],
        ],
      ),
    );
  }

  // ---------------- MODUL ----------------
  Widget _gridModul(List<_Modul> modul) {
    if (modul.isEmpty) {
      return const Padding(
        padding: EdgeInsets.symmetric(vertical: 18),
        child: Center(
          child: Text('Modul tidak ditemukan.', style: TextStyle(fontSize: 13, color: kTextGray)),
        ),
      );
    }
    return LayoutBuilder(builder: (context, c) {
      final lebar = (c.maxWidth - 12) / 2;
      return Wrap(
        spacing: 12,
        runSpacing: 12,
        children: [
          for (final m in modul) SizedBox(width: lebar, child: _kartuModul(m)),
        ],
      );
    });
  }

  Widget _kartuModul(_Modul m) {
    return InkWell(
      borderRadius: BorderRadius.circular(18),
      onTap: () => _segera('Modul ${m.judul}'),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: _kartu(radius: 18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(color: m.latar, borderRadius: BorderRadius.circular(12)),
                  child: Icon(m.ikon, color: m.warna, size: 22),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(color: const Color(0xFFEAF1FB), borderRadius: BorderRadius.circular(10)),
                  child: Text('${m.artikel} Artikel',
                      style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: kTextGray)),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Text(m.judul,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w900, color: kTextDark)),
            const SizedBox(height: 4),
            Text(m.deskripsi,
                maxLines: 3,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 12, height: 1.35, color: kTextGray)),
            const SizedBox(height: 10),
            const Text('Pelajari →',
                style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: kDarkGreen)),
          ],
        ),
      ),
    );
  }

  // ---------------- KUIS ----------------
  Widget _kuis() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF8A5A00), Color(0xFF5C3A00)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(22),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              _chipKuis('Tantangan Pekan Ini', null),
              _chipKuis('1 Menit', Icons.timer_outlined),
              _chipKuis('+50 Poin Eco', Icons.star_rounded),
            ],
          ),
          const SizedBox(height: 14),
          const Text('Kuis Pintar Pemilahan Sampah',
              style: TextStyle(fontSize: 21, fontWeight: FontWeight.w900, color: Colors.white)),
          const SizedBox(height: 8),
          Text(
            'Jawab benar 3 soal trivia seputar pemilahan di Plamo Garden, langsung klaim bonus poin belanja sembako murah!',
            style: TextStyle(fontSize: 13.5, height: 1.45, color: Colors.white.withValues(alpha: 0.85)),
          ),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            height: 52,
            child: ElevatedButton.icon(
              onPressed: () => _segera('Kuis'),
              icon: const Icon(Icons.quiz_outlined, size: 20),
              label: const Text('Mulai Kuis Cepat Sekarang'),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.white,
                foregroundColor: _kCokelatTua,
                elevation: 0,
                textStyle: const TextStyle(fontSize: 15, fontWeight: FontWeight.w900),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _chipKuis(String teks, IconData? ikon) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.16),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: Colors.white.withValues(alpha: 0.25)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (ikon != null) ...[
            Icon(ikon, size: 14, color: Colors.white),
            const SizedBox(width: 4),
          ],
          Text(teks, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Colors.white)),
        ],
      ),
    );
  }

  // ---------------- 4 ATURAN EMAS ----------------
  Widget _aturanEmas() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text('4 Aturan Emas TRASHPAY Plamo',
            style: TextStyle(fontSize: 19, fontWeight: FontWeight.w900, color: kTextDark)),
        const SizedBox(height: 12),
        Container(
          padding: const EdgeInsets.all(16),
          decoration: _kartu(),
          child: Column(
            children: [
              for (var n = 0; n < _kAturan.length; n++)
                Padding(
                  padding: EdgeInsets.only(bottom: n == _kAturan.length - 1 ? 0 : 16),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        width: 34,
                        height: 34,
                        alignment: Alignment.center,
                        decoration: const BoxDecoration(color: Color(0xFF7BE3A5), shape: BoxShape.circle),
                        child: Text('${n + 1}',
                            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: kDarkGreen)),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(_kAturan[n].$1,
                                style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: kTextDark)),
                            const SizedBox(height: 3),
                            Text(_kAturan[n].$2,
                                style: const TextStyle(fontSize: 12.5, height: 1.4, color: kTextGray)),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }

  // ---------------- AGENDA ----------------
  Widget _agenda() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: _kartu(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(color: const Color(0xFFDDE9FF), borderRadius: BorderRadius.circular(10)),
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.event_outlined, size: 14, color: kLinkBlue),
                    SizedBox(width: 5),
                    Text('Sabtu, 29 Maret 2025',
                        style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: kLinkBlue)),
                  ],
                ),
              ),
              const Spacer(),
              const Text('08.30 - 11.00 WIB', style: TextStyle(fontSize: 12.5, color: kTextGray)),
            ],
          ),
          const SizedBox(height: 14),
          const Text('Workshop Pembuatan Sabun Organik dari Minyak Jelantah',
              style: TextStyle(fontSize: 17.5, height: 1.3, fontWeight: FontWeight.w900, color: kTextDark)),
          const SizedBox(height: 8),
          const Text(
            'Pelatihan interaktif untuk ibu-ibu dan warga perumahan, dipandu langsung oleh tim penggiat lingkungan Politeknik Batam.',
            style: TextStyle(fontSize: 13, height: 1.45, color: kTextGray),
          ),
          const SizedBox(height: 14),
          const Divider(height: 1),
          const SizedBox(height: 12),
          Row(
            children: [
              const Icon(Icons.location_on_outlined, size: 16, color: Color(0xFFD64545)),
              const SizedBox(width: 6),
              const Expanded(
                child: Text('Balai RW 08 Plamo Garden Batam Centre',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontSize: 12.5, color: kTextGray)),
              ),
              const SizedBox(width: 8),
              ElevatedButton(
                onPressed: () {
                  setState(() => _terdaftar = !_terdaftar);
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(
                      content: Text(_terdaftar ? 'Kamu terdaftar di workshop ini' : 'Pendaftaran dibatalkan'),
                      duration: const Duration(seconds: 1),
                    ),
                  );
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: _terdaftar ? const Color(0xFFD4F5E2) : kDarkGreen,
                  foregroundColor: _terdaftar ? kDarkGreen : Colors.white,
                  elevation: 0,
                  padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
                  textStyle: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                ),
                child: Text(_terdaftar ? 'Terdaftar ✓' : 'Daftar Gratis'),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // ---------------- TANYA PENGURUS ----------------
  Widget _tanya() {
    return InkWell(
      borderRadius: BorderRadius.circular(20),
      onTap: () => _segera('WhatsApp pengurus'),
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: const Color(0xFFE6F3FF),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: const Color(0xFFCFE6FA)),
        ),
        child: Row(
          children: [
            Container(
              width: 48,
              height: 48,
              decoration: const BoxDecoration(color: Color(0xFF7BE3A5), shape: BoxShape.circle),
              child: const Icon(Icons.chat_rounded, color: kDarkGreen),
            ),
            const SizedBox(width: 14),
            const Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Punya Pertanyaan Spesifik?',
                      style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w900, color: kTextDark)),
                  SizedBox(height: 3),
                  Text('Tanyakan pada pengurus Bank Sampah Plamo Garden via WhatsApp hotline.',
                      style: TextStyle(fontSize: 12.5, height: 1.4, color: kTextGray)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ---------------- UTIL ----------------
  BoxDecoration _kartu({double radius = 22}) {
    return BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(radius),
      boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 10, offset: const Offset(0, 3))],
    );
  }

  Widget _judulBagian(String judul, {String? kanan, String? lencana}) {
    return Row(
      children: [
        Expanded(
          child: Text(judul, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900, color: kTextDark)),
        ),
        if (kanan != null)
          Text(kanan, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: kPrimaryGreen)),
        if (lencana != null)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            decoration: BoxDecoration(color: const Color(0xFFD4F5E2), borderRadius: BorderRadius.circular(14)),
            child: Text(lencana,
                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: kDarkGreen)),
          ),
      ],
    );
  }
}

// Tong sampah kecil untuk gambar sampul artikel (hiasan).
class _TongSampah extends StatelessWidget {
  final Color warna;
  final IconData ikon;
  const _TongSampah({required this.warna, required this.ikon});

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 50,
          height: 7,
          decoration: BoxDecoration(
            color: Color.lerp(warna, Colors.black, 0.2),
            borderRadius: const BorderRadius.vertical(top: Radius.circular(4)),
          ),
        ),
        Container(
          width: 44,
          height: 52,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            color: warna,
            borderRadius: const BorderRadius.vertical(bottom: Radius.circular(6)),
          ),
          child: Icon(ikon, color: Colors.white, size: 24),
        ),
      ],
    );
  }
}