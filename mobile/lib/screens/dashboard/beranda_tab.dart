import 'package:flutter/material.dart';
import '../auth/auth_shared_widgets.dart';
import '../../services/api_service.dart';
import '../saldo/saldo_insentif_page.dart';
import '../notifikasi/notifikasi_page.dart';
import '../notifikasi/notifikasi_store.dart';
import '../riwayat/riwayat_transaksi_page.dart';
import '../setoran/setoran_status_page.dart';

const _kSaldoGradient = LinearGradient(
  colors: [Color(0xFF00573A), Color(0xFF0B8A5F)],
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
);
const _kPanel = Color(0xFFEEF1FB);

/// 125000 -> "125.000"
String formatRupiah(num v) {
  final s = v.round().toString();
  final buf = StringBuffer();
  for (var i = 0; i < s.length; i++) {
    if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
    buf.write(s[i]);
  }
  return buf.toString();
}

class _HargaItem {
  final String nama;
  final int harga;
  final String tren; // contoh: '+5%' atau 'Tetap'
  final IconData icon;
  final Color warna;
  const _HargaItem(this.nama, this.harga, this.tren, this.icon, this.warna);
}

class BerandaTab extends StatefulWidget {
  final VoidCallback onSetorTap;
  final VoidCallback onEdukasiTap; // pindah ke tab Edukasi
  const BerandaTab({
    super.key,
    required this.onSetorTap,
    required this.onEdukasiTap,
  });

  @override
  State<BerandaTab> createState() => _BerandaTabState();
}

class _BerandaTabState extends State<BerandaTab> {
  bool _saldoTersembunyi = false;
  bool _adaNotifBaru = false;

  // ===== DATA DARI API (GET /api/dashboard) =====
  bool _loading = true;
  String? _error;
  String _nama = '';
  String _alamat = 'Warga Plamo Garden, Batam';
  int _saldo = 0;
  bool _punyaAntrean = false;
  int _nomorKamu = 0;
  int _nomorDilayani = 0;
  String _statusAntrean = 'Menunggu';
  static const _lokasi = 'Bank Sampah Plamo Garden';
  static const _alamatLokasi = 'Jl. Angsana No. 1, Komp. Plamo Garden';
  static const _jamOperasional = '08.00 - 16.00 WIB';
  double _totalSampahKg = 0;
  int _totalTransaksi = 0;
  int _totalCuan = 0;
  String? _hargaDiperbarui;
  List<_HargaItem> _hargaSampah = [];
  // ==============================================

  @override
  void initState() {
    super.initState();
    _muat();
    _cekNotif();
  }

  Future<void> _muat() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await ApiService().getDashboard();
      final j = Map<String, dynamic>.from(res.data as Map);
      final a = j['antrean'] as Map<String, dynamic>?;
      if (!mounted) return;
      setState(() {
        _nama = j['nama'] as String;
        final al = j['alamat'] as String?;
        if (al != null && al.isNotEmpty) _alamat = al;
        _saldo = (j['saldo'] as num).toInt();
        _totalSampahKg = (j['total_kg'] as num).toDouble();
        _totalTransaksi = (j['total_transaksi'] as num).toInt();
        _totalCuan = (j['total_cuan'] as num).toInt();
        _punyaAntrean = a != null;
        if (a != null) {
          _nomorKamu = (a['nomor_kamu'] as num).toInt();
          _nomorDilayani = (a['nomor_dilayani'] as num).toInt();
          _statusAntrean = a['status'] as String;
        }
        _hargaDiperbarui = j['harga_diperbarui'] as String?;
        _hargaSampah = [
          for (final h in (j['harga_sampah'] as List))
            _hargaItemDari(h['nama'] as String, (h['harga'] as num).toInt()),
        ];
      });
    } catch (_) {
      if (mounted) {
        setState(() => _error = 'Gagal memuat dashboard. Periksa koneksi lalu coba lagi.');
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  /// Cek apakah masih ada notifikasi yang belum dibaca (untuk titik merah lonceng).
  Future<void> _cekNotif() async {
    try {
      final res = await ApiService().getNotifikasi();
      final dibaca = await NotifikasiStore.ambil();
      final ids = (res.data['data'] as List).map((e) => '${e['id']}');
      if (mounted) {
        setState(() => _adaNotifBaru = ids.any((id) => !dibaca.contains(id)));
      }
    } catch (_) {}
  }

  /// Ikon + warna dipilih dari nama jenis sampah.
  _HargaItem _hargaItemDari(String nama, int harga) {
    final n = nama.toLowerCase();
    if (n.contains('plastik')) {
      return _HargaItem(nama, harga, 'Tetap', Icons.local_drink_outlined, const Color(0xFF1565C0));
    }
    if (n.contains('kertas') || n.contains('kardus')) {
      return _HargaItem(nama, harga, 'Tetap', Icons.inventory_2_outlined, const Color(0xFF00695C));
    }
    return _HargaItem(nama, harga, 'Tetap', Icons.category_outlined, const Color(0xFFE65100));
  }

  String _formatNomor(int n) => 'A-${n.toString().padLeft(3, '0')}';

  int get _sisaSebelumKamu => _nomorKamu - _nomorDilayani - 1;

  Future<void> _bukaSaldo() async {
    await Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => const SaldoInsentifPage()),
    );
    if (mounted) {
      _muat(); // segarkan saldo setelah kembali
      _cekNotif();
    }
  }

  Future<void> _bukaNotifikasi() async {
    await Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => const NotifikasiPage()),
    );
    if (mounted) _cekNotif(); // titik merah hilang kalau sudah dibaca semua
  }

  void _bukaRiwayat() {
    Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => const RiwayatTransaksiPage()),
    );
  }

  void _bukaStatusAntrean() {
    Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => const SetoranStatusPage()),
    );
  }

  // ignore: unused_element
  void _soon(String fitur) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('$fitur belum tersedia'), duration: const Duration(seconds: 1)),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_loading && _nama.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null && _nama.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(_error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              ElevatedButton(onPressed: _muat, child: const Text('Coba lagi')),
            ],
          ),
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: () async {
        await _muat();
        await _cekNotif();
      },
      child: SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _buildTopBar(),
          const SizedBox(height: 14),
          _buildGreeting(),
          const SizedBox(height: 16),
          _buildSaldoCard(),
          const SizedBox(height: 16),
          if (_punyaAntrean) ...[
            _buildAntreanCard(),
            const SizedBox(height: 22),
          ],
          _buildAksiCepat(),
          const SizedBox(height: 22),
          _buildStatistik(),
          const SizedBox(height: 22),
          _buildHargaSampah(),
          const SizedBox(height: 20),
          _buildTips(),
        ],
      ),
      ),
    );
  }

  // ---------------- TOP BAR ----------------
  Widget _buildTopBar() {
    return Row(
      children: [
        const Text('TRASHPAY', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: kDarkGreen)),
        const Spacer(),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
          decoration: BoxDecoration(color: kTabBg, borderRadius: BorderRadius.circular(20)),
          child: const Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(Icons.location_on_outlined, size: 15, color: kDarkGreen),
              SizedBox(width: 4),
              Text('Plamo Garden, Batam', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: kDarkGreen)),
            ],
          ),
        ),
      ],
    );
  }

  // ---------------- GREETING ----------------
  Widget _buildGreeting() {
    return Row(
      children: [
        Stack(
          children: [
            const CircleAvatar(
              radius: 26,
              backgroundColor: kBadgeGreenBg,
              child: Icon(Icons.person, color: kDarkGreen, size: 28),
              // TODO: ganti dengan foto profil: backgroundImage: NetworkImage(url)
            ),
            Positioned(
              right: 0,
              bottom: 0,
              child: Container(
                width: 14,
                height: 14,
                decoration: BoxDecoration(
                  color: const Color(0xFF2ECC71),
                  shape: BoxShape.circle,
                  border: Border.all(color: Colors.white, width: 2),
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
              Text('Hallo, $_nama  👋',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: kTextDark)),
              const SizedBox(height: 2),
              Row(
                children: [
                  const Icon(Icons.verified_outlined, size: 14, color: kPrimaryGreen),
                  const SizedBox(width: 4),
                  Expanded(
                    child: Text(_alamat,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 12, color: kTextGray, fontWeight: FontWeight.w500)),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(width: 8),
        InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: _bukaNotifikasi,
          child: Container(
            width: 46,
            height: 46,
            decoration: BoxDecoration(color: kTabBg, borderRadius: BorderRadius.circular(16)),
            child: Stack(
              alignment: Alignment.center,
              children: [
                const Icon(Icons.notifications_none, color: kTextDark),
                if (_adaNotifBaru)
                  Positioned(
                    top: 11,
                    right: 12,
                    child: Container(
                      width: 9,
                      height: 9,
                      decoration: const BoxDecoration(color: Colors.red, shape: BoxShape.circle),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  // ---------------- SALDO ----------------
  Widget _buildSaldoCard() {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: _kSaldoGradient,
        borderRadius: BorderRadius.circular(24),
        boxShadow: [BoxShadow(color: kDarkGreen.withValues(alpha: 0.25), blurRadius: 16, offset: const Offset(0, 6))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text('SALDO TABUNGAN SAMPAH',
                  style: TextStyle(
                      fontSize: 12, fontWeight: FontWeight.w700, letterSpacing: 1, color: Colors.white.withValues(alpha: 0.8))),
              const SizedBox(width: 8),
              InkWell(
                onTap: () => setState(() => _saldoTersembunyi = !_saldoTersembunyi),
                child: Icon(
                  _saldoTersembunyi ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                  size: 18,
                  color: Colors.white.withValues(alpha: 0.8),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text.rich(
            TextSpan(
              children: [
                TextSpan(
                    text: 'Rp ',
                    style: TextStyle(fontSize: 20, fontWeight: FontWeight.w600, color: Colors.white.withValues(alpha: 0.8))),
                TextSpan(
                    text: _saldoTersembunyi ? '••••••' : formatRupiah(_saldo),
                    style: const TextStyle(fontSize: 38, fontWeight: FontWeight.w800, color: Colors.white)),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(child: _pillButton('Tarik Saldo', Icons.payments_outlined, filled: true, onTap: _bukaSaldo)),
              const SizedBox(width: 12),
              Expanded(child: _pillButton('Riwayat', Icons.history, filled: false, onTap: _bukaRiwayat)),
            ],
          ),
        ],
      ),
    );
  }

  Widget _pillButton(String label, IconData icon, {required bool filled, required VoidCallback onTap}) {
    return Material(
      color: filled ? Colors.white : Colors.white.withValues(alpha: 0.18),
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 14),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 19, color: filled ? kDarkGreen : Colors.white),
              const SizedBox(width: 8),
              Text(label,
                  style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.bold, color: filled ? kDarkGreen : Colors.white)),
            ],
          ),
        ),
      ),
    );
  }

  // ---------------- ANTREAN AKTIF ----------------
  Widget _buildAntreanCard() {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(24),
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.06), blurRadius: 12, offset: const Offset(0, 4))],
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        children: [
          Container(
            color: const Color(0xFF006B4B),
            padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 14),
            child: Row(
              children: [
                Container(width: 9, height: 9, decoration: const BoxDecoration(color: Color(0xFF6EF0B5), shape: BoxShape.circle)),
                const SizedBox(width: 10),
                const Text('ANTREAN SETORAN AKTIF',
                    style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, letterSpacing: 0.5, color: Colors.white)),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                  decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.2), borderRadius: BorderRadius.circular(20)),
                  child: Text(_statusAntrean,
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.white)),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(18),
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
                          const Text('NOMOR GILIRAN KAMU',
                              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, letterSpacing: 0.5, color: kTextGray)),
                          const SizedBox(height: 4),
                          Text(_formatNomor(_nomorKamu),
                              style: const TextStyle(fontSize: 44, fontWeight: FontWeight.w800, color: kDarkGreen, height: 1.1)),
                          // Kolom 'kategori' sudah dihapus dari database, jadi diganti info jadwal
                          const Text('Jadwal: Sabtu, 08.00 - 11.00',
                              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: kTextGray)),
                        ],
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                      decoration: BoxDecoration(color: _kPanel, borderRadius: BorderRadius.circular(16)),
                      child: Column(
                        children: [
                          const Text('Sedang Ditimbang',
                              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: kTextDark)),
                          const SizedBox(height: 2),
                          Text(_formatNomor(_nomorDilayani),
                              style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: kLinkBlue)),
                          const Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(Icons.timer_outlined, size: 13, color: kLinkBlue),
                              SizedBox(width: 3),
                              Text('±15 mnt lagi', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.bold, color: kLinkBlue)),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(color: const Color(0xFFDDE6FA), borderRadius: BorderRadius.circular(14)),
                  child: Row(
                    children: [
                      const Icon(Icons.notifications_active, color: kLinkBlue, size: 22),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          _sisaSebelumKamu <= 0
                              ? 'Giliranmu sebentar lagi!\nPersiapkan sampah di meja verifikasi.'
                              : 'Hanya $_sisaSebelumKamu antrean sebelum kamu!\nPersiapkan sampah di meja verifikasi.',
                          style: const TextStyle(fontSize: 13.5, color: kTextDark, height: 1.35),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
                _dashedLine(),
                const SizedBox(height: 16),
                const Row(
                  children: [
                    Icon(Icons.storefront_outlined, size: 22, color: kTextDark),
                    SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(_lokasi, style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: kTextDark)),
                          Text(_alamatLokasi, style: TextStyle(fontSize: 12, color: kTextGray, fontWeight: FontWeight.w500)),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Icon(Icons.schedule, size: 22, color: kTextGray),
                    SizedBox(width: 10),
                    Text('Operasional: $_jamOperasional',
                        style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w600, color: kTextDark)),
                  ],
                ),
                const SizedBox(height: 16),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: _bukaStatusAntrean,
                    icon: const Icon(Icons.qr_code_2, color: Colors.white),
                    label: const Text('Lihat Status Antrean',
                        style: TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.bold)),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF006B4B),
                      padding: const EdgeInsets.symmetric(vertical: 16),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                      elevation: 0,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _dashedLine() {
    return LayoutBuilder(builder: (context, c) {
      final n = (c.maxWidth / 9).floor();
      return Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: List.generate(n, (_) => Container(width: 5, height: 1.5, color: const Color(0xFFCFD8DC))),
      );
    });
  }

  // ---------------- AKSI CEPAT ----------------
  Widget _buildAksiCepat() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader('Aksi Cepat', trailing: const Text('Layanan Warga', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: kPrimaryGreen))),
        const SizedBox(height: 12),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: [
            _aksiItem('Setor Sampah', Icons.recycling, filled: true, onTap: widget.onSetorTap),
            _aksiItem('Lihat Antrean', Icons.confirmation_number_outlined, onTap: _bukaStatusAntrean),
            _aksiItem('Tarik Saldo', Icons.account_balance_wallet_outlined, onTap: _bukaSaldo),
          ],
        ),
      ],
    );
  }

  Widget _aksiItem(String label, IconData icon, {bool filled = false, required VoidCallback onTap}) {
    return InkWell(
      borderRadius: BorderRadius.circular(18),
      onTap: onTap,
      child: SizedBox(
        width: 92,
        child: Column(
          children: [
            Container(
              width: 64,
              height: 64,
              decoration: BoxDecoration(
                color: filled ? kDarkGreen : const Color(0xFFDDE6FA),
                borderRadius: BorderRadius.circular(20),
              ),
              child: Icon(icon, size: 28, color: filled ? Colors.white : kLinkBlue),
            ),
            const SizedBox(height: 8),
            Text(label,
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: filled ? kDarkGreen : kTextDark)),
          ],
        ),
      ),
    );
  }

  // ---------------- STATISTIK ----------------
  Widget _buildStatistik() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionHeader('Statistik Pilah Warga',
            trailing: Text('Periode ${DateTime.now().year}',
                style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: kTextGray))),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: _statCard(Icons.scale_outlined, const Color(0xFFDDE6FA), kLinkBlue, 'Total Sampah', '$_totalSampahKg'.replaceAll('.', ','), ' kg'),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _statCard(Icons.receipt_long_outlined, const Color(0xFFDDE6FA), kLinkBlue, 'Total Transaksi', '$_totalTransaksi', ' Kali'),
            ),
          ],
        ),
        const SizedBox(height: 12),
        _statCard(Icons.savings_outlined, const Color(0xFFA7F3D0), kDarkGreen, 'Total Cuan', 'Rp ${formatRupiah(_totalCuan)}', ''),
      ],
    );
  }

  Widget _statCard(IconData icon, Color bg, Color fg, String label, String value, String unit) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 8, offset: const Offset(0, 2))],
      ),
      child: Row(
        children: [
          Container(
            width: 48,
            height: 48,
            decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(14)),
            child: Icon(icon, color: fg, size: 24),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(label, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: kTextGray)),
                const SizedBox(height: 2),
                Text.rich(
                  TextSpan(children: [
                    TextSpan(text: value, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800, color: kTextDark)),
                    TextSpan(text: unit, style: const TextStyle(fontSize: 12.5, color: kTextGray)),
                  ]),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ---------------- HARGA SAMPAH ----------------
  Widget _buildHargaSampah() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            const Expanded(
              child: Text('Harga Sampah Hari Ini',
                  style: TextStyle(fontSize: 19, fontWeight: FontWeight.w800, color: kTextDark)),
            ),
            InkWell(
              onTap: widget.onEdukasiTap, // buka tab Edukasi (Cek Sampah Saya)
              child: const Text('Katalog Lengkap',
                  style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: kLinkBlue)),
            ),
          ],
        ),
        const SizedBox(height: 4),
        // Waktu ini diisi dari jenis_sampah.updated_at (harga terakhir diubah pengurus)
        Text(_hargaDiperbarui == null ? 'Harga dari pengurus' : 'Diperbarui pengurus pukul $_hargaDiperbarui',
            style: TextStyle(fontSize: 12, color: kTextGray, fontWeight: FontWeight.w500)),
        const SizedBox(height: 12),
        SizedBox(
          height: 130,
          child: ListView.separated(
            scrollDirection: Axis.horizontal,
            itemCount: _hargaSampah.length,
            separatorBuilder: (context, i) => const SizedBox(width: 12),
            itemBuilder: (context, i) => _hargaCard(_hargaSampah[i]),
          ),
        ),
      ],
    );
  }

  Widget _hargaCard(_HargaItem h) {
    final naik = h.tren.startsWith('+');
    return Container(
      width: 160,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 8, offset: const Offset(0, 2))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(color: h.warna.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(11)),
                child: Icon(h.icon, size: 20, color: h.warna),
              ),
              const Spacer(),
              Icon(naik ? Icons.trending_up : Icons.trending_flat, size: 15, color: naik ? kPrimaryGreen : kTextGray),
              const SizedBox(width: 3),
              Text(h.tren,
                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: naik ? kPrimaryGreen : kTextGray)),
            ],
          ),
          const Spacer(),
          Text(h.nama,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: kTextGray)),
          const SizedBox(height: 2),
          Text.rich(
            TextSpan(children: [
              TextSpan(text: 'Rp ${formatRupiah(h.harga)}', style: TextStyle(fontSize: 19, fontWeight: FontWeight.w800, color: h.warna)),
              const TextSpan(text: '/kg', style: TextStyle(fontSize: 12, color: kTextGray)),
            ]),
          ),
        ],
      ),
    );
  }

  // ---------------- TIPS ----------------
  Widget _buildTips() {
    return Material(
      color: _kPanel,
      borderRadius: BorderRadius.circular(22),
      child: InkWell(
        borderRadius: BorderRadius.circular(22),
        onTap: widget.onEdukasiTap, // buka tab Edukasi
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 50,
                height: 50,
                decoration: const BoxDecoration(color: Color(0xFF9DF5CF), shape: BoxShape.circle),
                child: const Icon(Icons.lightbulb_outline, color: kDarkGreen, size: 26),
              ),
              const SizedBox(width: 14),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Tips Pilah Hari Ini  ✨',
                        style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: kDarkGreen)),
                    SizedBox(height: 4),
                    Text(
                      'Keringkan botol plastik dan pipihkan sebelum disetor untuk mempermudah penimbangan dan menghemat ruang wadahmu!',
                      style: TextStyle(fontSize: 13.5, color: kTextGray, height: 1.45),
                    ),
                    SizedBox(height: 8),
                    Text('Pelajari selengkapnya →',
                        style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: kDarkGreen)),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _sectionHeader(String title, {Widget? trailing}) {
    return Row(
      children: [
        Expanded(child: Text(title, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w800, color: kTextDark))),
        ?trailing,
      ],
    );
  }
}