import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import 'transaksi_detail_page.dart';

// ---------------------------------------------------------------------------
// WARNA
// ---------------------------------------------------------------------------
class _Warna {
  static const hijauTua = Color(0xFF0B6B2B);
  static const hijauTeks = Color(0xFF1B7F37);
  static const hijauMuda = Color(0xFFA7F0B5);
  static const hijauPillTeks = Color(0xFF0B5A22);
  static const latar = Color(0xFFF3F8FF);
  static const panelBiru = Color(0xFFE6F3FF);
  static const abu = Color(0xFF5F6B76);
  static const abuPill = Color(0xFFDDE6EE);
  static const bayangan = Color(0x14000000);
}

// ---------------------------------------------------------------------------
// MODEL
// ---------------------------------------------------------------------------
enum JenisTransaksi { setoran, penarikan }

enum KategoriSampah { plastik, kardus, minyak, kaca, tunai, lainnya }

class RiwayatTransaksi {
  final String kode;
  final String judul;
  final DateTime waktu;
  final JenisTransaksi jenis;
  final KategoriSampah kategori;
  final int nominal;
  final String status;
  final String labelDetail;
  final String nilaiDetail;
  final String lokasi;

  const RiwayatTransaksi({
    required this.kode,
    required this.judul,
    required this.waktu,
    required this.jenis,
    required this.kategori,
    required this.nominal,
    required this.status,
    required this.labelDetail,
    required this.nilaiDetail,
    required this.lokasi,
  });

  bool get masuk => jenis == JenisTransaksi.setoran;

  factory RiwayatTransaksi.fromJson(Map<String, dynamic> j) {
    final jenisStr = (j['jenis'] ?? '').toString().toLowerCase();
    final jenis = jenisStr.contains('tarik')
        ? JenisTransaksi.penarikan
        : JenisTransaksi.setoran;

    final namaSampah = (j['nama_sampah'] ?? '').toString();
    final n = namaSampah.toLowerCase();

    KategoriSampah kategori;
    if (jenis == JenisTransaksi.penarikan) {
      kategori = KategoriSampah.tunai;
    } else if (n.contains('plastik') || n.contains('pet') || n.contains('botol plastik')) {
      kategori = KategoriSampah.plastik;
    } else if (n.contains('kardus') || n.contains('karton') || n.contains('kertas')) {
      kategori = KategoriSampah.kardus;
    } else if (n.contains('minyak') || n.contains('jelantah')) {
      kategori = KategoriSampah.minyak;
    } else if (n.contains('kaca')) {
      kategori = KategoriSampah.kaca;
    } else {
      kategori = KategoriSampah.lainnya;
    }

    String labelDetail;
    String nilaiDetail;
    if (jenis == JenisTransaksi.penarikan) {
      labelDetail = 'Metode:';
      final m = (j['metode'] ?? '').toString().trim();
      nilaiDetail = m.isEmpty ? 'Tunai di Posko' : m;
    } else {
      final berat = double.tryParse((j['berat_kg'] ?? '0').toString()) ?? 0;
      final teksBerat = berat.toStringAsFixed(1);
      if (kategori == KategoriSampah.minyak) {
        labelDetail = 'Volume Terukur:';
        nilaiDetail = '$teksBerat Liter';
      } else {
        labelDetail = 'Timbangan Resmi:';
        nilaiDetail = '$teksBerat kg';
      }
    }

    final statusMentah = (j['status'] ?? '').toString().trim();
    final status = statusMentah.isEmpty
        ? '-'
        : statusMentah[0].toUpperCase() + statusMentah.substring(1);

    return RiwayatTransaksi(
      kode: (j['kode'] ?? '-').toString(),
      judul: (j['judul'] ?? (namaSampah.isEmpty ? 'Transaksi' : namaSampah)).toString(),
      waktu: DateTime.tryParse((j['waktu'] ?? '').toString())?.toLocal() ?? DateTime.now(),
      jenis: jenis,
      kategori: kategori,
      nominal: (num.tryParse((j['nominal'] ?? '0').toString()) ?? 0).toInt(),
      status: status,
      labelDetail: labelDetail,
      nilaiDetail: nilaiDetail,
      lokasi: '',
    );
  }
}

// ---------------------------------------------------------------------------
// SUMBER DATA
// ---------------------------------------------------------------------------
abstract class TransaksiRepository {
  Future<List<RiwayatTransaksi>> ambilRiwayat();
}

class ApiTransaksiRepository implements TransaksiRepository {
  @override
  Future<List<RiwayatTransaksi>> ambilRiwayat() async {
    final res = await ApiService().getRiwayatTransaksi();
    final body = res.data;
    final list = (body is Map ? body['data'] : body) as List? ?? [];
    return list
        .map((e) => RiwayatTransaksi.fromJson(Map<String, dynamic>.from(e as Map)))
        .toList();
  }
}

// ---------------------------------------------------------------------------
// FORMAT
// ---------------------------------------------------------------------------
String _rupiah(int n) {
  final s = n.toString();
  final buf = StringBuffer();
  for (var i = 0; i < s.length; i++) {
    if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
    buf.write(s[i]);
  }
  return 'Rp$buf';
}

String _tanggal(DateTime d) {
  const bulan = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
  ];
  String dua(int x) => x.toString().padLeft(2, '0');
  return '${d.day} ${bulan[d.month - 1]} ${d.year}, ${dua(d.hour)}:${dua(d.minute)}';
}

// ---------------------------------------------------------------------------
// HALAMAN
// ---------------------------------------------------------------------------
enum _Filter { semua, setoran, penarikan }

class RiwayatTransaksiPage extends StatefulWidget {
  final TransaksiRepository? repository;

  const RiwayatTransaksiPage({super.key, this.repository});

  @override
  State<RiwayatTransaksiPage> createState() => _RiwayatTransaksiPageState();
}

class _RiwayatTransaksiPageState extends State<RiwayatTransaksiPage> {
  late final TransaksiRepository _repo;
  final _cariCtrl = TextEditingController();
  _Filter _filter = _Filter.semua;
  String _kataKunci = '';

  bool _memuat = true;
  String? _error;
  List<RiwayatTransaksi> _semua = [];

  @override
  void initState() {
    super.initState();
    _repo = widget.repository ?? ApiTransaksiRepository();
    _muat();
  }

  @override
  void dispose() {
    _cariCtrl.dispose();
    super.dispose();
  }

  Future<void> _muat() async {
    setState(() {
      _memuat = true;
      _error = null;
    });
    try {
      final data = await _repo.ambilRiwayat();
      if (!mounted) return;
      setState(() {
        _semua = data;
        _memuat = false;
      });
    } catch (e) {
      debugPrint('Gagal memuat riwayat: $e');
      if (!mounted) return;
      setState(() {
        _error = 'Gagal memuat riwayat transaksi.';
        _memuat = false;
      });
    }
  }

  List<RiwayatTransaksi> get _tampil {
    final q = _kataKunci.trim().toLowerCase();
    return _semua.where((t) {
      final cocokFilter = switch (_filter) {
        _Filter.semua => true,
        _Filter.setoran => t.jenis == JenisTransaksi.setoran,
        _Filter.penarikan => t.jenis == JenisTransaksi.penarikan,
      };
      if (!cocokFilter) return false;
      if (q.isEmpty) return true;
      return t.kode.toLowerCase().contains(q) || t.judul.toLowerCase().contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final daftar = _tampil;

    return Scaffold(
      backgroundColor: _Warna.latar,
      body: SafeArea(
        child: RefreshIndicator(
          color: _Warna.hijauTua,
          onRefresh: _muat,
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
            children: [
              // Tombol kembali: hanya muncul kalau halaman dibuka lewat push
              // (misalnya dari tombol Riwayat di beranda), bukan sebagai tab.
              if (Navigator.of(context).canPop())
                Align(
                  alignment: Alignment.centerLeft,
                  child: IconButton(
                    padding: EdgeInsets.zero,
                    alignment: Alignment.centerLeft,
                    icon: const Icon(Icons.arrow_back, color: Color(0xFF111827)),
                    onPressed: () => Navigator.of(context).pop(),
                  ),
                ),
              _header(),
              const SizedBox(height: 16),
              _kotakCari(),
              const SizedBox(height: 14),
              _barisFilter(),
              const SizedBox(height: 16),
              _barisTotal(daftar.length),
              const SizedBox(height: 10),
              if (_memuat)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 48),
                  child: Center(
                    child: CircularProgressIndicator(color: _Warna.hijauTua),
                  ),
                )
              else if (_error != null)
                _pesanKosong(_error!, tombol: 'Coba lagi', aksi: _muat)
              else if (daftar.isEmpty)
                _pesanKosong('Belum ada transaksi.')
              else
                for (final t in daftar) ...[
                  _KartuTransaksi(data: t),
                  const SizedBox(height: 14),
                ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _header() {
    return const Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'PLAMO GARDEN',
                style: TextStyle(
                  fontSize: 10,
                  fontWeight: FontWeight.w800,
                  letterSpacing: 0.8,
                  color: _Warna.hijauTua,
                ),
              ),
              SizedBox(height: 2),
              Text(
                'Riwayat Transaksi',
                style: TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF111827),
                ),
              ),
            ],
          ),
        ),
        Icon(Icons.notifications_none_rounded, size: 26, color: Color(0xFF111827)),
      ],
    );
  }

  Widget _kotakCari() {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: const [
          BoxShadow(color: _Warna.bayangan, blurRadius: 8, offset: Offset(0, 2)),
        ],
      ),
      child: TextField(
        controller: _cariCtrl,
        onChanged: (v) => setState(() => _kataKunci = v),
        textInputAction: TextInputAction.search,
        decoration: InputDecoration(
          hintText: 'Cari nomor transaksi atau jenis sampah',
          hintStyle: const TextStyle(fontSize: 14, color: _Warna.abu),
          prefixIcon: const Icon(Icons.search_rounded, color: _Warna.abu),
          suffixIcon: _kataKunci.isEmpty
              ? null
              : IconButton(
                  icon: const Icon(Icons.close_rounded, size: 18),
                  onPressed: () {
                    _cariCtrl.clear();
                    setState(() => _kataKunci = '');
                  },
                ),
          border: InputBorder.none,
          contentPadding: const EdgeInsets.symmetric(vertical: 16),
        ),
      ),
    );
  }

  Widget _barisFilter() {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          _chip('Semua Transaksi', Icons.swap_horiz_rounded, _Filter.semua),
          const SizedBox(width: 8),
          _chip('Setoran Sampah', Icons.recycling_rounded, _Filter.setoran),
          const SizedBox(width: 8),
          _chip('Penarikan Saldo', Icons.payments_outlined, _Filter.penarikan),
        ],
      ),
    );
  }

  Widget _chip(String label, IconData ikon, _Filter nilai) {
    final aktif = _filter == nilai;
    return GestureDetector(
      onTap: () => setState(() => _filter = nilai),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        decoration: BoxDecoration(
          color: aktif ? _Warna.hijauTua : Colors.white,
          borderRadius: BorderRadius.circular(24),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(ikon, size: 18, color: aktif ? Colors.white : _Warna.abu),
            const SizedBox(width: 8),
            Text(
              label,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: aktif ? Colors.white : const Color(0xFF111827),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _barisTotal(int jumlah) {
    return Row(
      children: [
        const Text(
          'Total Aktivitas',
          style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
        ),
        const SizedBox(width: 8),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
          decoration: BoxDecoration(
            color: _Warna.hijauMuda,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Text(
            '$jumlah Catatan',
            style: const TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w800,
              color: _Warna.hijauPillTeks,
            ),
          ),
        ),
        const Spacer(),
        const Icon(Icons.eco_outlined, size: 15, color: _Warna.hijauTeks),
        const SizedBox(width: 4),
        const Text(
          'Eco-Impact RT 04',
          style: TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w700,
            color: _Warna.hijauTeks,
          ),
        ),
      ],
    );
  }

  Widget _pesanKosong(String teks, {String? tombol, VoidCallback? aksi}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 48),
      child: Column(
        children: [
          const Icon(Icons.receipt_long_outlined, size: 48, color: _Warna.abu),
          const SizedBox(height: 12),
          Text(teks, style: const TextStyle(color: _Warna.abu)),
          if (tombol != null && aksi != null) ...[
            const SizedBox(height: 12),
            TextButton(onPressed: aksi, child: Text(tombol)),
          ],
        ],
      ),
    );
  }
}

// ---------------------------------------------------------------------------
// KARTU TRANSAKSI
// ---------------------------------------------------------------------------
class _KartuTransaksi extends StatelessWidget {
  final RiwayatTransaksi data;

  const _KartuTransaksi({required this.data});

  (IconData, Color, Color) get _gaya {
    switch (data.kategori) {
      case KategoriSampah.plastik:
        return (Icons.water_drop_outlined, const Color(0xFFCFF5D6), _Warna.hijauTeks);
      case KategoriSampah.kardus:
        return (Icons.inventory_2_outlined, const Color(0xFFFFE2B8), const Color(0xFF8A5A00));
      case KategoriSampah.minyak:
        return (Icons.oil_barrel_outlined, const Color(0xFFFFE4A8), const Color(0xFF8A5A00));
      case KategoriSampah.kaca:
        return (Icons.liquor_outlined, const Color(0xFFD9E6F2), const Color(0xFF3F5B73));
      case KategoriSampah.tunai:
        return (Icons.account_balance_wallet_outlined, const Color(0xFFD9E6F2), const Color(0xFF3F5B73));
      case KategoriSampah.lainnya:
        return (Icons.recycling_rounded, const Color(0xFFCFF5D6), _Warna.hijauTeks);
    }
  }

  IconData get _ikonDetail {
    switch (data.kategori) {
      case KategoriSampah.minyak:
        return Icons.water_drop_outlined;
      case KategoriSampah.tunai:
        return Icons.payments_outlined;
      default:
        return Icons.scale_outlined;
    }
  }

  (Color, Color) get _warnaStatus {
    final s = data.status.toLowerCase();
    if (s == 'selesai' || s == 'berhasil') {
      return (_Warna.hijauMuda, _Warna.hijauPillTeks);
    }
    if (s == 'ditolak') {
      return (const Color(0xFFFFD9D9), const Color(0xFFB42318));
    }
    return (const Color(0xFFFFE9B0), const Color(0xFF8A5A00));
  }

  @override
  Widget build(BuildContext context) {
    final (ikon, latarIkon, warnaIkon) = _gaya;
    final (latarStatus, teksStatus) = _warnaStatus;
    final nominal = '${data.masuk ? '+' : '-'}${_rupiah(data.nominal)}';

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        boxShadow: const [
          BoxShadow(color: _Warna.bayangan, blurRadius: 10, offset: Offset(0, 3)),
        ],
      ),
      child: Column(
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: latarIkon,
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Icon(ikon, color: warnaIkon, size: 26),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      data.judul,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF111827),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      data.kode,
                      style: const TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w800,
                        color: _Warna.abu,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      _tanggal(data.waktu),
                      style: const TextStyle(fontSize: 12, color: _Warna.abu),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    nominal,
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      color: data.masuk ? _Warna.hijauTeks : const Color(0xFF111827),
                    ),
                  ),
                  const SizedBox(height: 6),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                    decoration: BoxDecoration(
                      color: latarStatus,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      data.status,
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: teksStatus,
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: 12),
          InkWell(
            borderRadius: BorderRadius.circular(14),
            onTap: () {
              Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => TransaksiDetailPage(data: data),
                ),
              );
            },
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
              decoration: BoxDecoration(
                color: _Warna.panelBiru,
                borderRadius: BorderRadius.circular(14),
              ),
              child: Row(
                children: [
                  Icon(_ikonDetail, size: 20, color: _Warna.abu),
                  const SizedBox(width: 8),
                  Text(
                    data.labelDetail,
                    style: const TextStyle(fontSize: 12, color: _Warna.abu),
                  ),
                  const SizedBox(width: 6),
                  Text(
                    data.nilaiDetail,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF111827),
                    ),
                  ),
                  const Spacer(),
                  if (data.lokasi.isNotEmpty)
                    Flexible(
                      child: Text(
                        data.lokasi,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        textAlign: TextAlign.right,
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: _Warna.hijauTeks,
                        ),
                      ),
                    ),
                  const SizedBox(width: 4),
                  const Icon(Icons.chevron_right_rounded, size: 18, color: _Warna.hijauTeks),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}