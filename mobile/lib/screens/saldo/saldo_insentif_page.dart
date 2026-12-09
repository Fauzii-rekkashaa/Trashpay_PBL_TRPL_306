import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import '../../services/api_service.dart';

const _hijauTua = Color(0xFF2E7D32);
const _hijauTeks = Color(0xFF1B7F37);
const _hijauMuda = Color(0xFFA7F0B5);
const _latar = Color(0xFFF3F8FF);
const _abu = Color(0xFF5F6B76);
const _gelap = Color(0xFF111827);

String _rupiah(int n) {
  final s = n.abs().toString();
  final buf = StringBuffer();
  for (var i = 0; i < s.length; i++) {
    if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
    buf.write(s[i]);
  }
  return 'Rp$buf';
}

String _tgl(DateTime d) {
  const b = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  return '${d.day} ${b[d.month - 1]} ${d.year}';
}

int _int(dynamic v) => (num.tryParse('${v ?? 0}') ?? 0).toInt();
double _dbl(dynamic v) => (num.tryParse('${v ?? 0}') ?? 0).toDouble();

class _Imbalan {
  final String judul;
  final DateTime waktu;
  final double? beratKg;
  final int nominal;
  final bool masuk;
  final String status;

  _Imbalan({
    required this.judul,
    required this.waktu,
    required this.beratKg,
    required this.nominal,
    required this.masuk,
    required this.status,
  });

  factory _Imbalan.fromJson(Map<String, dynamic> j) => _Imbalan(
        judul: (j['judul'] ?? '-').toString(),
        waktu: DateTime.tryParse('${j['waktu']}')?.toLocal() ?? DateTime.now(),
        beratKg: j['berat_kg'] == null ? null : _dbl(j['berat_kg']),
        nominal: _int(j['nominal']),
        masuk: j['masuk'] == true,
        status: (j['status'] ?? '-').toString(),
      );
}

class SaldoInsentifPage extends StatefulWidget {
  const SaldoInsentifPage({super.key});

  @override
  State<SaldoInsentifPage> createState() => _SaldoInsentifPageState();
}

class _SaldoInsentifPageState extends State<SaldoInsentifPage> {
  bool _memuat = true;
  bool _mengirim = false;
  bool _tampilSaldo = true;
  String? _error;

  int _saldo = 0;
  int _pendapatan = 0;
  int _jumlahSetor = 0;
  double _kg = 0;
  bool _menunggu = false;
  List<_Imbalan> _riwayat = [];

  @override
  void initState() {
    super.initState();
    _muat();
  }

  Future<void> _muat() async {
    setState(() {
      _memuat = true;
      _error = null;
    });
    try {
      final res = await ApiService().getSaldoInsentif();
      final d = Map<String, dynamic>.from((res.data as Map)['data'] as Map);
      final list = (d['riwayat'] as List? ?? [])
          .map((e) => _Imbalan.fromJson(Map<String, dynamic>.from(e as Map)))
          .toList();
      if (!mounted) return;
      setState(() {
        _saldo = _int(d['saldo']);
        _pendapatan = _int(d['total_pendapatan']);
        _kg = _dbl(d['total_terpilah_kg']);
        _jumlahSetor = _int(d['jumlah_setor']);
        _menunggu = d['penarikan_menunggu'] == true;
        _riwayat = list;
        _memuat = false;
      });
    } catch (e) {
      debugPrint('Gagal memuat saldo: $e');
      if (!mounted) return;
      setState(() {
        _error = 'Gagal memuat data saldo.';
        _memuat = false;
      });
    }
  }

  void _pesan(String teks) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(teks)));
  }

  Future<void> _tarik() async {
    final ya = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Tarik Saldo'),
        content: Text('Ajukan penarikan tunai ${_rupiah(_saldo)} di Loket Posko RT?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
          TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Ya, Tarik')),
        ],
      ),
    );
    if (ya != true) return;

    setState(() => _mengirim = true);
    try {
      await ApiService().ajukanPenarikan(_saldo);
      if (!mounted) return;
      _pesan('Penarikan diajukan. Tunggu persetujuan pengurus.');
      await _muat();
    } on DioException catch (e) {
      final data = e.response?.data;
      final msg = (data is Map && data['message'] != null)
          ? data['message'].toString()
          : 'Gagal mengajukan penarikan.';
      if (mounted) _pesan(msg);
    } catch (_) {
      if (mounted) _pesan('Gagal mengajukan penarikan.');
    } finally {
      if (mounted) setState(() => _mengirim = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bisaTarik = _saldo > 0 && !_menunggu && !_mengirim;

    return Scaffold(
      backgroundColor: _latar,
      appBar: AppBar(
        backgroundColor: _latar,
        elevation: 0,
        scrolledUnderElevation: 0,
        foregroundColor: _gelap,
        title: const Text(
          'Informasi Saldo & Insentif',
          style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
        ),
      ),
      body: SafeArea(
        child: RefreshIndicator(
          color: _hijauTua,
          onRefresh: _muat,
          child: _memuat
              ? ListView(children: const [
                  SizedBox(height: 200),
                  Center(child: CircularProgressIndicator(color: _hijauTua)),
                ])
              : _error != null
                  ? ListView(children: [
                      const SizedBox(height: 160),
                      Center(child: Text(_error!, style: const TextStyle(color: _abu))),
                      Center(child: TextButton(onPressed: _muat, child: const Text('Coba lagi'))),
                    ])
                  : ListView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                      children: [
                        const Text(
                          'Kelola jerih payah pilah sampahmu di sini',
                          style: TextStyle(fontSize: 13, color: _abu),
                        ),
                        const SizedBox(height: 14),
                        _kartuSaldo(bisaTarik),
                        const SizedBox(height: 14),
                        Row(
                          children: [
                            Expanded(
                              child: _kartuStat(
                                Icons.trending_up_rounded,
                                'Total Pendapatan',
                                _rupiah(_pendapatan),
                                'Dari setoran selesai',
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: _kartuStat(
                                Icons.scale_outlined,
                                'Total Terpilah',
                                '${_kg.toStringAsFixed(1)} kg',
                                '$_jumlahSetor× setor',
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 22),
                        const Text(
                          'Pilihan Penarikan Insentif',
                          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _gelap),
                        ),
                        const SizedBox(height: 10),
                        _pilihan(
                          ikon: Icons.payments_outlined,
                          judul: 'Tunai di Loket Posko RT',
                          label: 'Utama',
                          deskripsi: 'Pembayaran langsung tunai di tempat saat setor sampah',
                          aktif: true,
                        ),
                        const SizedBox(height: 10),
                        _pilihan(
                          ikon: Icons.receipt_long_outlined,
                          judul: 'Potong Iuran Sampah RT',
                          label: 'Segera',
                          deskripsi: 'Iuran kebersihan lingkungan warga RT',
                          aktif: false,
                        ),
                        const SizedBox(height: 22),
                        const Text(
                          'Riwayat Imbalan Terbaru',
                          style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _gelap),
                        ),
                        const SizedBox(height: 10),
                        if (_riwayat.isEmpty)
                          const Padding(
                            padding: EdgeInsets.symmetric(vertical: 24),
                            child: Center(
                              child: Text('Belum ada riwayat.', style: TextStyle(color: _abu)),
                            ),
                          )
                        else
                          for (final r in _riwayat) ...[
                            _barisRiwayat(r),
                            const SizedBox(height: 10),
                          ],
                      ],
                    ),
        ),
      ),
      bottomNavigationBar: _memuat || _error != null
          ? null
          : Container(
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
              decoration: const BoxDecoration(
                color: Colors.white,
                boxShadow: [BoxShadow(color: Color(0x14000000), blurRadius: 10, offset: Offset(0, -2))],
              ),
              child: SafeArea(
                top: false,
                child: Row(
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Text(
                          'TOTAL PENARIKAN',
                          style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: _abu),
                        ),
                        Text(
                          _rupiah(_saldo),
                          style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w900, color: _hijauTua),
                        ),
                      ],
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: SizedBox(
                        height: 52,
                        child: ElevatedButton.icon(
                          onPressed: bisaTarik ? _tarik : null,
                          icon: _mengirim
                              ? const SizedBox(
                                  width: 16,
                                  height: 16,
                                  child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                )
                              : const Icon(Icons.account_balance_wallet_outlined, size: 18),
                          label: Text(_menunggu ? 'Menunggu Persetujuan' : 'Tarik Saldo Sekarang'),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: _hijauTua,
                            foregroundColor: Colors.white,
                            disabledBackgroundColor: const Color(0xFFB8C4BB),
                            disabledForegroundColor: Colors.white,
                            elevation: 0,
                            textStyle: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(26)),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _kartuSaldo(bool bisaTarik) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(24),
        gradient: const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xFF3E8E41), Color(0xFF1B5E20)],
        ),
        boxShadow: const [BoxShadow(color: Color(0x33000000), blurRadius: 14, offset: Offset(0, 6))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: Colors.white.withOpacity(0.18),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.account_balance_wallet_outlined, color: Colors.white, size: 18),
              ),
              const SizedBox(width: 10),
              const Expanded(
                child: Text(
                  'Saldo Tabungan Sampah',
                  style: TextStyle(color: Colors.white, fontSize: 13, fontWeight: FontWeight.w600),
                ),
              ),
              IconButton(
                onPressed: () => setState(() => _tampilSaldo = !_tampilSaldo),
                icon: Icon(
                  _tampilSaldo ? Icons.visibility_outlined : Icons.visibility_off_outlined,
                  color: Colors.white,
                  size: 20,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Flexible(
                child: Text(
                  _tampilSaldo ? _rupiah(_saldo) : 'Rp ••••••',
                  style: const TextStyle(color: Colors.white, fontSize: 32, fontWeight: FontWeight.w900),
                ),
              ),
              const SizedBox(width: 10),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
                decoration: BoxDecoration(
                  color: Colors.white.withOpacity(0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Text(
                  'Tersedia',
                  style: TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700),
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Row(
            children: [
              const Icon(Icons.check_circle_outline, size: 14, color: Color(0xFFB9F6CA)),
              const SizedBox(width: 6),
              Text(
                _menunggu ? 'Ada penarikan yang menunggu persetujuan' : 'Bisa ditarik atau ditukar kapan saja',
                style: const TextStyle(color: Color(0xFFB9F6CA), fontSize: 12),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: ElevatedButton.icon(
                  onPressed: bisaTarik ? _tarik : null,
                  icon: const Icon(Icons.payments_outlined, size: 18),
                  label: const Text('Tarik Tunai'),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.white,
                    foregroundColor: _hijauTua,
                    disabledBackgroundColor: Colors.white70,
                    elevation: 0,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    textStyle: const TextStyle(fontWeight: FontWeight.w800),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: ElevatedButton.icon(
                  onPressed: () => _pesan('Token & PPOB segera hadir'),
                  icon: const Icon(Icons.bolt_outlined, size: 18),
                  label: const Text('Token & PPOB'),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.white.withOpacity(0.18),
                    foregroundColor: Colors.white,
                    elevation: 0,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    textStyle: const TextStyle(fontWeight: FontWeight.w800),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _kartuStat(IconData ikon, String label, String nilai, String catatan) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: const [BoxShadow(color: Color(0x14000000), blurRadius: 8, offset: Offset(0, 2))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: const Color(0xFFCFF5D6),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(ikon, size: 18, color: _hijauTeks),
          ),
          const SizedBox(height: 10),
          Text(label, style: const TextStyle(fontSize: 12, color: _abu)),
          const SizedBox(height: 2),
          Text(nilai, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: _gelap)),
          const SizedBox(height: 4),
          Text(
            catatan,
            style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _hijauTeks),
          ),
        ],
      ),
    );
  }

  Widget _pilihan({
    required IconData ikon,
    required String judul,
    required String label,
    required String deskripsi,
    required bool aktif,
  }) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: aktif ? const Color(0xFFA5D6A7) : Colors.transparent, width: 2),
      ),
      child: Row(
        children: [
          Container(
            width: 48,
            height: 48,
            decoration: BoxDecoration(
              color: aktif ? _hijauMuda : const Color(0xFFE6F3FF),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Icon(ikon, color: aktif ? _hijauTeks : _abu),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Flexible(
                      child: Text(
                        judul,
                        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: _gelap),
                      ),
                    ),
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                      decoration: BoxDecoration(
                        color: aktif ? _hijauTua : const Color(0xFFFFE9B0),
                        borderRadius: BorderRadius.circular(5),
                      ),
                      child: Text(
                        label,
                        style: TextStyle(
                          fontSize: 9,
                          fontWeight: FontWeight.w800,
                          color: aktif ? Colors.white : const Color(0xFF8A5A00),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 4),
                Text(deskripsi, style: const TextStyle(fontSize: 12, color: _abu)),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Icon(
            aktif ? Icons.radio_button_checked : Icons.radio_button_unchecked,
            color: aktif ? _hijauTua : const Color(0xFFB8C4CC),
          ),
        ],
      ),
    );
  }

  Widget _barisRiwayat(_Imbalan r) {
    final s = r.status.toLowerCase();
    final hijau = s == 'berhasil' || s == 'selesai';
    final merah = s == 'ditolak';
    final latar = hijau
        ? _hijauMuda
        : merah
            ? const Color(0xFFFFD9D9)
            : const Color(0xFFFFE9B0);
    final teks = hijau
        ? const Color(0xFF0B5A22)
        : merah
            ? const Color(0xFFB42318)
            : const Color(0xFF8A5A00);
    final sub = r.beratKg != null
        ? '${_tgl(r.waktu)} • ${r.beratKg!.toStringAsFixed(1)} kg disetor'
        : '${_tgl(r.waktu)} • ${r.status}';

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        boxShadow: const [BoxShadow(color: Color(0x14000000), blurRadius: 8, offset: Offset(0, 2))],
      ),
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: r.masuk ? _hijauMuda : const Color(0xFFDDE6EE),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(
              r.masuk ? Icons.recycling_rounded : Icons.payments_outlined,
              color: r.masuk ? _hijauTeks : _abu,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  r.judul,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _gelap),
                ),
                const SizedBox(height: 3),
                Text(sub, style: const TextStyle(fontSize: 11, color: _abu)),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                '${r.masuk ? '+' : '-'}${_rupiah(r.nominal)}',
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w900,
                  color: r.masuk ? _hijauTeks : _gelap,
                ),
              ),
              const SizedBox(height: 4),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(color: latar, borderRadius: BorderRadius.circular(6)),
                child: Text(
                  r.status,
                  style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: teks),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}