import 'package:flutter/material.dart';
import '../../services/api_service.dart';
import 'notifikasi_store.dart';

const _hijau = Color(0xFF14612E);
const _bgPage = Color(0xFFF2F7FD);

class _Notif {
  final String id, kategori, judul, isi;
  final DateTime? waktu;
  _Notif(this.id, this.kategori, this.judul, this.isi, this.waktu);

  factory _Notif.fromJson(Map<String, dynamic> j) => _Notif(
        '${j['id']}',
        '${j['kategori'] ?? 'sistem'}',
        '${j['judul'] ?? ''}',
        '${j['isi'] ?? ''}',
        DateTime.tryParse('${j['waktu']}')?.toLocal(),
      );
}

class NotifikasiPage extends StatefulWidget {
  const NotifikasiPage({super.key});

  @override
  State<NotifikasiPage> createState() => _NotifikasiPageState();
}

class _NotifikasiPageState extends State<NotifikasiPage> {
  final _api = ApiService();
  List<_Notif> _items = [];
  Set<String> _dibaca = {};
  bool _loading = true;
  String? _error;
  String _filter = 'semua';

  @override
  void initState() {
    super.initState();
    _muat();
  }

  Future<void> _muat() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await _api.getNotifikasi();
      final dibaca = await NotifikasiStore.ambil();
      final list = (res.data['data'] as List)
          .map((e) => _Notif.fromJson(Map<String, dynamic>.from(e)))
          .toList();
      if (!mounted) return;
      setState(() {
        _items = list;
        _dibaca = dibaca;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Gagal memuat notifikasi';
        _loading = false;
      });
    }
  }

  bool _baru(_Notif n) => !_dibaca.contains(n.id);
  int get _jumlahBaru => _items.where(_baru).length;

  List<_Notif> get _tampil =>
      _filter == 'semua' ? _items : _items.where((n) => n.kategori == _filter).toList();

  Future<void> _tandaiSatu(_Notif n) async {
    if (!_baru(n)) return;
    setState(() => _dibaca.add(n.id));
    await NotifikasiStore.tambah([n.id]);
  }

  Future<void> _tandaiSemua() async {
    final ids = _items.map((e) => e.id).toList();
    setState(() => _dibaca.addAll(ids));
    await NotifikasiStore.tambah(ids);
  }

  String _lalu(DateTime? t) {
    if (t == null) return '';
    final d = DateTime.now().difference(t);
    if (d.inMinutes < 1) return 'Baru saja';
    if (d.inMinutes < 60) return '${d.inMinutes} mnt lalu';
    if (d.inHours < 24) return '${d.inHours} jam lalu';
    if (d.inDays == 1) return 'Kemarin';
    const bln = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return '${t.day} ${bln[t.month - 1]} ${t.year}';
  }

  ({IconData ikon, Color warna, Color bg, String label}) _gaya(String k) {
    switch (k) {
      case 'saldo':
        return (ikon: Icons.account_balance_wallet, warna: _hijau, bg: const Color(0xFFA8F0B0), label: 'Saldo');
      case 'setoran':
        return (ikon: Icons.verified, warna: _hijau, bg: const Color(0xFFA8F0B0), label: 'Setoran');
      default:
        return (ikon: Icons.eco, warna: _hijau, bg: const Color(0xFFA8F0B0), label: 'Sistem RT');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _bgPage,
      appBar: AppBar(
        backgroundColor: _bgPage,
        elevation: 0,
        scrolledUnderElevation: 0,
        iconTheme: const IconThemeData(color: Colors.black87),
        title: const Text('Notifikasi',
            style: TextStyle(fontWeight: FontWeight.w700, fontSize: 18, color: Colors.black87)),
      ),
      body: RefreshIndicator(
        onRefresh: _muat,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
          children: [
            _header(),
            const SizedBox(height: 14),
            _chips(),
            const SizedBox(height: 14),
            if (_loading)
              const Padding(
                padding: EdgeInsets.only(top: 60),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (_error != null)
              Padding(
                padding: const EdgeInsets.only(top: 40),
                child: Column(children: [
                  Text(_error!),
                  TextButton(onPressed: _muat, child: const Text('Coba lagi')),
                ]),
              )
            else if (_tampil.isEmpty)
              const Padding(
                padding: EdgeInsets.only(top: 60),
                child: Center(child: Text('Belum ada notifikasi')),
              )
            else
              ..._tampil.map(_kartu),
            const SizedBox(height: 8),
            _pengaturan(),
          ],
        ),
      ),
    );
  }

  Widget _header() {
    return Row(
      children: [
        const Text('Pemberitahuan', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700)),
        const SizedBox(width: 8),
        if (_jumlahBaru > 0)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
            decoration: BoxDecoration(color: const Color(0xFFA8F0B0), borderRadius: BorderRadius.circular(12)),
            child: Text('$_jumlahBaru Baru',
                style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _hijau)),
          ),
        const Spacer(),
        TextButton.icon(
          onPressed: _jumlahBaru == 0 ? null : _tandaiSemua,
          icon: const Icon(Icons.done_all, size: 18),
          label: const Text('Tandai Semua\nDibaca', textAlign: TextAlign.center, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
          style: TextButton.styleFrom(foregroundColor: _hijau),
        ),
      ],
    );
  }

  Widget _chips() {
    Widget chip(String key, String label) {
      final aktif = _filter == key;
      return Padding(
        padding: const EdgeInsets.only(right: 8),
        child: GestureDetector(
          onTap: () => setState(() => _filter = key),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            decoration: BoxDecoration(
              color: aktif ? _hijau : Colors.white,
              borderRadius: BorderRadius.circular(22),
            ),
            child: Text(
              key == 'semua' ? '$label  ${_items.length}' : label,
              style: TextStyle(
                  fontSize: 13, fontWeight: FontWeight.w700, color: aktif ? Colors.white : Colors.black87),
            ),
          ),
        ),
      );
    }

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(children: [
        chip('semua', 'Semua'),
        chip('setoran', 'Setoran'),
        chip('saldo', 'Saldo'),
        chip('sistem', 'Sistem RT'),
      ]),
    );
  }

  Widget _kartu(_Notif n) {
    final g = _gaya(n.kategori);
    final baru = _baru(n);
    return GestureDetector(
      onTap: () => _tandaiSatu(n),
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: baru ? const Color(0xFFE8F3FF) : Colors.white,
          borderRadius: BorderRadius.circular(16),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Stack(clipBehavior: Clip.none, children: [
              CircleAvatar(radius: 22, backgroundColor: g.bg, child: Icon(g.ikon, color: g.warna)),
              if (baru)
                Positioned(
                  right: -2,
                  top: -2,
                  child: Container(
                    width: 10,
                    height: 10,
                    decoration: const BoxDecoration(color: _hijau, shape: BoxShape.circle),
                  ),
                ),
            ]),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                      decoration: BoxDecoration(color: g.bg.withValues(alpha: 0.6), borderRadius: BorderRadius.circular(10)),
                      child: Text(g.label,
                          style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: _hijau)),
                    ),
                    const Spacer(),
                    Text(_lalu(n.waktu), style: const TextStyle(fontSize: 11, color: Colors.black54)),
                  ]),
                  const SizedBox(height: 8),
                  Text(n.judul, style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 4),
                  Text(n.isi, style: const TextStyle(fontSize: 13, color: Colors.black87, height: 1.4)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _pengaturan() {
    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: () => ScaffoldMessenger.of(context)
          .showSnackBar(const SnackBar(content: Text('Pengaturan notifikasi segera hadir'))),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(color: const Color(0xFFE3EEF3), borderRadius: BorderRadius.circular(16)),
        child: const Row(children: [
          CircleAvatar(radius: 20, backgroundColor: Colors.white, child: Icon(Icons.notifications_active_outlined, color: _hijau)),
          SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text('Pengaturan Notifikasi', style: TextStyle(fontWeight: FontWeight.w700)),
              Text('Atur notifikasi WhatsApp dan App', style: TextStyle(fontSize: 12, color: Colors.black54)),
            ]),
          ),
          Icon(Icons.chevron_right),
        ]),
      ),
    );
  }
}